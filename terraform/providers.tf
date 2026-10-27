# Talks to the Swarm manager on the Lightsail instance over SSH.
# Needs a local `ssh` binary and a key that can log in as `admin`.
provider "docker" {
  host     = "ssh://${var.ssh_user}@${var.instance_ip}:22"
  ssh_opts = ["-o", "StrictHostKeyChecking=accept-new", "-o", "BatchMode=yes"]
}
