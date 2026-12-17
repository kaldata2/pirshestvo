# Първа проверка на сървъра: версии и налични инструменти.
php -v | head -1
which composer && composer --version 2>/dev/null | head -1
which node npm 2>/dev/null
git --version
df -h "$HOME" | tail -1
php -m | tr '\n' ' '
