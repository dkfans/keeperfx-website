FROM alpine:latest

# Install vsftpd and shadow (for user/password management)
# OpenSSL for FTP over TLS
RUN apk add --no-cache vsftpd shadow openssl

# Setup some important directories
RUN mkdir -p /var/run/vsftpd/empty /etc/ssl/private

# Copy required configuration file
COPY vsftpd.conf /etc/vsftpd/vsftpd.conf

# Copy start script
COPY start.sh /start.sh
RUN chmod +x /start.sh

# Expose the ports to be mapped
EXPOSE 21 21100-21110

CMD ["/start.sh"]
