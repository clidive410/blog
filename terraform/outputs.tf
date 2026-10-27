output "site_url" {
  value = "https://${var.site_host}"
}

output "services" {
  value = [docker_service.caddy.name, docker_service.wordpress.name, docker_service.db.name]
}
