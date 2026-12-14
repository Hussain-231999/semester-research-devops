# Ansible (in progress)

`inventory.ini` targets every running application container through the
`community.docker.docker` connection plugin, and `install_monitoring.yml`
idempotently installs and verifies monitoring packages in each one.
