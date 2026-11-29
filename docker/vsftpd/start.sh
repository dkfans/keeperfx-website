#!/bin/sh
set -e

FTP_USER=${FTP_USER:-fileuser}
FTP_PASS=${FTP_PASS:-secretPassword1}
PUID=${PUID:-33}
PGID=${PGID:-33}

# Generate self-signed cert for FTPS if missing
if [ ! -f /etc/ssl/private/vsftpd.pem ]; then
    openssl req -x509 -nodes -days 3650 -newkey rsa:2048 \
        -keyout /etc/ssl/private/vsftpd.pem \
        -out /etc/ssl/private/vsftpd.pem \
        -subj "/CN=mini-ftp-server" >/dev/null 2>&1
    chmod 600 /etc/ssl/private/vsftpd.pem
fi

# Create group if PGID does not exist
if ! getent group "$PGID" >/dev/null 2>&1; then
    groupadd -o -r -g "$PGID" "$FTP_USER"
fi

# Create FTP user
if ! id "$FTP_USER" >/dev/null 2>&1; then
    useradd -o -r -u "$PUID" -g "$PGID" -d /var/share -s /sbin/nologin "$FTP_USER"
fi
echo "$FTP_USER:$FTP_PASS" | chpasswd

# Create vsftpd log file and stream it to Docker stdout
touch /var/log/vsftpd.log
chmod 666 /var/log/vsftpd.log
tail -F /var/log/vsftpd.log &

# Log that we are starting
echo "Starting vsftpd (user: $FTP_USER, UID: $PUID, GID: $PGID)..."

# Start vsftpd
/usr/sbin/vsftpd /etc/vsftpd/vsftpd.conf
