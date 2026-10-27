locals {
  stack = "clidive"

  # Swarm secrets/configs are immutable: a new name per content lets Terraform
  # create the replacement before swapping it into the service.
  caddyfile        = file("${path.module}/../Caddyfile")
  caddyfile_name   = "${local.stack}_caddyfile_${substr(sha256(local.caddyfile), 0, 8)}"
  php_ini          = file("${path.module}/../php-hardening.ini")
  php_ini_name     = "${local.stack}_php_ini_${substr(sha256(local.php_ini), 0, 8)}"
  db_password_name = "${local.stack}_db_password_${substr(sha256(random_password.db.result), 0, 8)}"
  db_root_name     = "${local.stack}_db_root_password_${substr(sha256(random_password.db_root.result), 0, 8)}"

  wordpress_config_extra = <<-PHP
    /* Caddy terminates TLS; tell WordPress the real scheme and host. */
    if (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https') {
      $_SERVER['HTTPS'] = 'on';
    }
    define('WP_HOME', 'https://${var.site_host}');
    define('WP_SITEURL', 'https://${var.site_host}');
    define('DISALLOW_FILE_EDIT', true);
  PHP
}

# ---------------------------------------------------------------------------
# Secrets and configs
# ---------------------------------------------------------------------------

resource "random_password" "db" {
  length  = 32
  special = false
}

resource "random_password" "db_root" {
  length  = 32
  special = false
}

resource "docker_secret" "db_password" {
  name = local.db_password_name
  data = base64encode(random_password.db.result)

  lifecycle {
    create_before_destroy = true
  }
}

resource "docker_secret" "db_root_password" {
  name = local.db_root_name
  data = base64encode(random_password.db_root.result)

  lifecycle {
    create_before_destroy = true
  }
}

resource "docker_config" "caddyfile" {
  name = local.caddyfile_name
  data = base64encode(local.caddyfile)

  lifecycle {
    create_before_destroy = true
  }
}

resource "docker_config" "php_ini" {
  name = local.php_ini_name
  data = base64encode(local.php_ini)

  lifecycle {
    create_before_destroy = true
  }
}

# ---------------------------------------------------------------------------
# Network and volumes
# ---------------------------------------------------------------------------

resource "docker_network" "web" {
  name       = "${local.stack}_web"
  driver     = "overlay"
  attachable = true
}

resource "docker_volume" "caddy_data" {
  name = "${local.stack}_caddy_data"
}

resource "docker_volume" "caddy_config" {
  name = "${local.stack}_caddy_config"
}

resource "docker_volume" "wp_data" {
  name = "${local.stack}_wp_data"
}

resource "docker_volume" "db_data" {
  name = "${local.stack}_db_data"
}

# ---------------------------------------------------------------------------
# Services
# ---------------------------------------------------------------------------

resource "docker_service" "db" {
  name = "${local.stack}_db"

  task_spec {
    container_spec {
      image = var.mariadb_image

      env = {
        MARIADB_DATABASE           = "wordpress"
        MARIADB_USER               = "wordpress"
        MARIADB_PASSWORD_FILE      = "/run/secrets/db_password"
        MARIADB_ROOT_PASSWORD_FILE = "/run/secrets/db_root_password"
      }

      secrets {
        secret_id   = docker_secret.db_password.id
        secret_name = docker_secret.db_password.name
        file_name   = "/run/secrets/db_password"
      }

      secrets {
        secret_id   = docker_secret.db_root_password.id
        secret_name = docker_secret.db_root_password.name
        file_name   = "/run/secrets/db_root_password"
      }

      mounts {
        target = "/var/lib/mysql"
        source = docker_volume.db_data.name
        type   = "volume"
      }

      healthcheck {
        test     = ["CMD", "healthcheck.sh", "--connect", "--innodb_initialized"]
        interval = "10s"
        timeout  = "5s"
        retries  = 10
      }
    }

    networks_advanced {
      name = docker_network.web.id
    }

    restart_policy {
      condition = "any"
      delay     = "5s"
      window    = "0s" # Swarm reports 0s when unset; stating it avoids a perpetual diff
    }
  }

  mode {
    replicated {
      replicas = 1
    }
  }

  # A single stateful database: the old task must release the volume first.
  update_config {
    parallelism    = 1
    order          = "stop-first"
    failure_action = "rollback"
  }
}

resource "docker_service" "wordpress" {
  name = "${local.stack}_wordpress"

  task_spec {
    container_spec {
      image = var.wordpress_image

      env = {
        WORDPRESS_DB_HOST          = "${local.stack}_db"
        WORDPRESS_DB_NAME          = "wordpress"
        WORDPRESS_DB_USER          = "wordpress"
        WORDPRESS_DB_PASSWORD_FILE = "/run/secrets/db_password"
        WORDPRESS_CONFIG_EXTRA     = local.wordpress_config_extra
      }

      secrets {
        secret_id   = docker_secret.db_password.id
        secret_name = docker_secret.db_password.name
        file_name   = "/run/secrets/db_password"
      }

      configs {
        config_id   = docker_config.php_ini.id
        config_name = docker_config.php_ini.name
        file_name   = "/usr/local/etc/php/conf.d/zz-hardening.ini"
      }

      mounts {
        target = "/var/www/html"
        source = docker_volume.wp_data.name
        type   = "volume"
      }

      healthcheck {
        test         = ["CMD-SHELL", "curl -fsS -o /dev/null http://localhost/ || exit 1"]
        interval     = "15s"
        timeout      = "5s"
        retries      = 3
        start_period = "60s"
      }
    }

    networks_advanced {
      name = docker_network.web.id
    }

    restart_policy {
      condition = "any"
      delay     = "5s"
      window    = "0s" # Swarm reports 0s when unset; stating it avoids a perpetual diff
    }
  }

  mode {
    replicated {
      replicas = 1
    }
  }

  # Rolling update: start the new task, wait until healthy, then stop the old.
  update_config {
    parallelism    = 1
    delay          = "10s"
    order          = "start-first"
    failure_action = "rollback"
    monitor        = "30s"
  }

  rollback_config {
    parallelism = 1
    order       = "start-first"
  }

  depends_on = [docker_service.db]
}

resource "docker_service" "caddy" {
  name = "${local.stack}_caddy"

  task_spec {
    container_spec {
      image = var.caddy_image

      env = {
        SITE_HOST  = var.site_host
        ACME_EMAIL = var.acme_email
      }

      configs {
        config_id   = docker_config.caddyfile.id
        config_name = docker_config.caddyfile.name
        file_name   = "/etc/caddy/Caddyfile"
      }

      mounts {
        target = "/data"
        source = docker_volume.caddy_data.name
        type   = "volume"
      }

      mounts {
        target = "/config"
        source = docker_volume.caddy_config.name
        type   = "volume"
      }
    }

    networks_advanced {
      name = docker_network.web.id
    }

    restart_policy {
      condition = "any"
      delay     = "5s"
      window    = "0s" # Swarm reports 0s when unset; stating it avoids a perpetual diff
    }
  }

  mode {
    replicated {
      replicas = 1
    }
  }

  endpoint_spec {
    ports {
      target_port    = 80
      published_port = 80
      publish_mode   = "ingress"
    }
    ports {
      target_port    = 443
      published_port = 443
      publish_mode   = "ingress"
    }
    ports {
      target_port    = 443
      published_port = 443
      protocol       = "udp"
      publish_mode   = "ingress"
    }
  }

  update_config {
    parallelism    = 1
    order          = "start-first"
    failure_action = "rollback"
  }

  depends_on = [docker_service.wordpress]
}
