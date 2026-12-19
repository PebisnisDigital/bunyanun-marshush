#!/bin/sh
set -eu
php /opt/bunyanun/bootstrap.php
exec apache2-foreground
