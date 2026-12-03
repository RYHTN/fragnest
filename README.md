# fragnest
Coolify ile yayınlanan PHP sitesi (ana sayfa, yönetim paneli, radyo).

Ortam değişkenleri (Coolify > Environment Variables):
- MC_HOST: Minecraft sunucusunun yerel IP'si (örn. 192.168.1.60)
- MC_PORT: varsayılan 25565
- INSTALL_TOKEN: ilk kurulum için uzun rastgele bir metin

Kalıcı depolama (Coolify > Persistent Storage > Volume Mount):
- /var/www/fragdata   -> veritabanı
- /var/www/html/radio -> yüklenen şarkılar

İlk kurulum: https://alanadi/install.php?t=INSTALL_TOKEN , sonra /admin.php
