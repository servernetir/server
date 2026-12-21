#!/bin/bash
case "$1" in
iran|relay) ;;
*) exit 2;;
esac
set -e\nsecond=39\nif [[ "$1" == iran ]];then second=17;fi
cd /etc/systemd/system
test ! -e servernet-pulse.service
cat > servernet-pulse.service <<EOF
[Unit]
Description=ServerNet signed resource observations
After=network-online.target
[Service]
Type=oneshot
UMask=0077
TimeoutStartSec=48
Nice=10
NoNewPrivileges=yes
ExecStart=/usr/bin/python3 -I /usr/local/lib/servernet-radar/pulse.py $1
EOF
cat >servernet-pulse.timer <<EOF
[Unit]
Description=ServerNet resource sample every minute
[Timer]
OnCalendar=*-*-* *:*:$second
AccuracySec=2s
[Install]
WantedBy=timers.target
EOF
systemctl daemon-reload
systemctl start servernet-pulse.service
systemctl enable --now servernet-pulse.timer
systemctl show servernet-pulse.service -p Result
