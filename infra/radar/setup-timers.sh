set -e
cd /etc/systemd/system
test ! -e servernet-radar-versions.service
cat > servernet-radar-versions.service <<'EOF'
[Unit]
Description=ServerNet Radar versions
[Service]
Type=oneshot
UMask=0077
Nice=15
CPUQuota=90%
IOWeight=10
TimeoutStartSec=45min
ExecStart=/usr/bin/python3 -I /usr/local/lib/servernet-radar/versions.py
EOF
cat > servernet-radar-versions.timer <<'EOF'
[Unit]
Description=ServerNet scheduled versions
[Timer]
OnCalendar=*-*-* 00,06,12,18:25:00
[Install]
WantedBy=timers.target
EOF
test ! -e servernet-radar-verify.service
cat > servernet-radar-verify.service <<'EOF'
[Unit]
Description=ServerNet Radar verify
[Service]
Type=oneshot
UMask=0077
Nice=15
CPUQuota=20%
IOWeight=10
TimeoutStartSec=45min
ExecStart=/bin/bash /usr/local/lib/servernet-radar/verify.sh
EOF
cat > servernet-radar-verify.timer <<'EOF'
[Unit]
Description=ServerNet scheduled verify
[Timer]
OnCalendar=Sun *-*-* 04:45:00
[Install]
WantedBy=timers.target
EOF
systemctl daemon-reload
systemctl enable --now servernet-radar-{versions,verify}.timer
