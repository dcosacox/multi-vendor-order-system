CREATE DATABASE IF NOT EXISTS multi_vendor CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE DATABASE IF NOT EXISTS multi_vendor_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

GRANT ALL PRIVILEGES ON multi_vendor.* TO 'multi_vendor_user'@'%';
GRANT ALL PRIVILEGES ON multi_vendor_test.* TO 'multi_vendor_user'@'%';
FLUSH PRIVILEGES;
