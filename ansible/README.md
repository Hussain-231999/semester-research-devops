# Ansible: container configuration management

| File | Purpose |
| --- | --- |
| `inventory.ini` | Targets the four running containers (`fd-frontend`, `fd-backend-php`, `fd-ml-service`, `fd-mysql`) through the `community.docker.docker` connection plugin |
| `install_monitoring.yml` | Idempotent playbook: installs `curl`, `net-tools` and `procps` in every container with its own package manager (apt, apk or microdnf), then verifies them |

The control node is the EC2 host (Ansible and the `community.docker`
collection are installed there). The deploy job in
`.github/workflows/integration-e2e.yml` runs the playbook twice after every
deployment: the first run installs, the second proves idempotency
(`changed=0`).

Run it by hand on the EC2 instance:

```bash
cd ~/app/ansible
ansible-playbook -i inventory.ini install_monitoring.yml
```

Prerequisites on the control node:

```bash
sudo apt-get install -y ansible python3-docker
ansible-galaxy collection install community.docker
```
