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
  type    = string
  default = "wordpress:6-php8.3-apache"
}

variable "mariadb_image" {
  type    = string
  default = "mariadb:11"
}

variable "caddy_image" {
  type    = string
  default = "caddy:2.9"
}
