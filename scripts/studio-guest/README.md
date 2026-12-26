# Studio command worker

The worker makes outbound HTTPS requests. It has no listener. It never accepts a shell, login, arbitrary argv, address or executable. It checks the signed-in service binding in the panel, then checks the VM name, service label, managed label, agent flag and a short deadline locally. Only the diagnostic commands listed in guest_worker.py can be run on running managed Linux guests with a working QEMU guest agent. Results go to the requesting session. Existing API token permissions remain unchanged.

Generate a dedicated Ed25519 private key locally on the node. Keep the PEM file under /etc/servernet-studio-guest with mode 0600. Install only the base64 raw public key at the panel's private storage/app/private/studio-guest.pub. Test with --scope set to the disposable VM ID, then set --scope managed for enrolled guests. The agent announces its availability and the panel expires it after 55 seconds. A timeout does not retry the job. Stop the service and remove the public enrollment to disable dispatch. No reboot is required.

The signed panel interface also accepts one selected source in an existing Laravel project with a version check, private backup and explicit review. WordPress installs a new official plugin inactive. Plugin activation remains a separate reviewed action. No change circumvents file modification restrictions.
