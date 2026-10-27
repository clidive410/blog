variable "instance_ip" {
  description = "Static IP of the Lightsail instance (output of infra/terraform/lightsail)."
  type        = string
  default     = "18.132.215.72"
}

variable "ssh_user" {
  description = "SSH user on the instance (Lightsail Debian images use `admin`)."
  type        = string
  default     = "admin"
}

variable "site_host" {
  description = "Public hostname Caddy serves and obtains a certificate for."
  type        = string
  default     = "clidive.capella.dev"
}

variable "acme_email" {
  description = "Contact e-mail for Let's Encrypt expiry notices."
  type        = string
  default     = "gabriel@capella.pro"
}

variable "wordpress_image" {
  description = "Pin to a WordPress major/minor and a PHP branch in active support. Rebuilt by Docker within hours of a PHP security release; re-apply to pick it up."
  type        = string
  default     = "wordpress:7.1-php8.4-apache"
}

variable "mariadb_image" {
  type    = string
  default = "mariadb:11"
}

variable "caddy_image" {
  type    = string
  default = "caddy:2.9"
}
