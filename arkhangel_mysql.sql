SET NAMES utf8mb4;
DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` varchar(50) NOT NULL,
  `reg_date` varchar(20) NOT NULL,
  `user_type` varchar(50) NOT NULL,
  `company_name` varchar(255) NOT NULL,
  `contact_name` varchar(255) NOT NULL,
  `phone` varchar(50) NOT NULL,
  `email` varchar(255) NOT NULL,
  `inn` varchar(20) DEFAULT NULL,
  `ogrn` varchar(20) DEFAULT NULL,
  `kpp` varchar(20) DEFAULT NULL,
  `legal_address` text DEFAULT NULL,
  `postal_address` text DEFAULT NULL,
  `bank_name` varchar(255) DEFAULT NULL,
  `bank_account` varchar(50) DEFAULT NULL,
  `corr_account` varchar(50) DEFAULT NULL,
  `bik` varchar(20) DEFAULT NULL,
  `sro_number` varchar(50) DEFAULT NULL,
  `specializations` text DEFAULT NULL,
  `passport` varchar(100) DEFAULT NULL,
  `registration_address` text DEFAULT NULL,
  `self_employed_confirmed` tinyint(1) DEFAULT 0,
  `okved` varchar(255) DEFAULT NULL,
  `profile_activity` varchar(255) DEFAULT NULL,
  `director_name` varchar(255) DEFAULT NULL,
  `director_position` varchar(255) DEFAULT NULL,
  `document_basis` varchar(255) DEFAULT NULL,
  `registration_date` varchar(20) DEFAULT NULL,
  `okpo` varchar(20) DEFAULT NULL,
  `okfs` varchar(20) DEFAULT NULL,
  `rating` decimal(3,2) DEFAULT 0.00,
  `status` varchar(50) DEFAULT 'На проверке',
  `password` varchar(255) NOT NULL,
  `is_admin` tinyint(1) DEFAULT 0,
  `admin_role` varchar(50) DEFAULT '',
  PRIMARY KEY (`id`),
  UNIQUE KEY `user_id` (`user_id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

DROP TABLE IF EXISTS `orders`;
CREATE TABLE `orders` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `order_id` varchar(50) NOT NULL,
  `date` varchar(20) NOT NULL,
  `customer_id` varchar(50) NOT NULL,
  `title` varchar(255) NOT NULL,
  `object_type` varchar(100) NOT NULL,
  `rd_section` varchar(10) NOT NULL,
  `description` text DEFAULT NULL,
  `budget` decimal(15,2) NOT NULL,
  `deadline_days` int(11) NOT NULL,
  `region` varchar(100) NOT NULL,
  `status` varchar(50) DEFAULT 'Открыт',
  `executor_id` varchar(50) DEFAULT NULL,
  `completed_date` varchar(20) DEFAULT NULL,
  `drive_folder` varchar(500) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `order_id` (`order_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

DROP TABLE IF EXISTS `finance`;
CREATE TABLE `finance` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `record_id` varchar(50) NOT NULL,
  `date` varchar(20) NOT NULL,
  `type` varchar(50) NOT NULL,
  `order_id` varchar(50) DEFAULT NULL,
  `user_id` varchar(50) DEFAULT NULL,
  `amount` decimal(15,2) NOT NULL,
  `commission` decimal(15,2) NOT NULL,
  `net_amount` decimal(15,2) NOT NULL,
  `purpose` varchar(500) DEFAULT NULL,
  `method` varchar(100) DEFAULT 'Банковский перевод',
  `document` varchar(255) DEFAULT NULL,
  `status` varchar(50) DEFAULT 'Выполнено',
  PRIMARY KEY (`id`),
  UNIQUE KEY `record_id` (`record_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

DROP TABLE IF EXISTS `responses`;
CREATE TABLE `responses` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `response_id` varchar(50) NOT NULL,
  `date` varchar(20) NOT NULL,
  `order_id` varchar(50) NOT NULL,
  `executor_id` varchar(50) NOT NULL,
  `price` decimal(15,2) NOT NULL,
  `deadline` int(11) NOT NULL,
  `comment` text DEFAULT NULL,
  `status` varchar(50) DEFAULT 'Новый',
  PRIMARY KEY (`id`),
  UNIQUE KEY `response_id` (`response_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

DROP TABLE IF EXISTS `contracts`;
CREATE TABLE `contracts` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `contract_id` varchar(100) NOT NULL,
  `order_id` varchar(50) NOT NULL,
  `customer_id` varchar(50) NOT NULL,
  `executor_id` varchar(50) NOT NULL,
  `contract_data` longtext NOT NULL,
  `status` varchar(50) DEFAULT 'Черновик',
  `created_at` varchar(20) NOT NULL,
  `signed_customer_at` varchar(20) DEFAULT NULL,
  `signed_executor_at` varchar(20) DEFAULT NULL,
  `commission_total` decimal(15,2) DEFAULT 0.00,
  `executor_paid` decimal(15,2) DEFAULT 0.00,
  PRIMARY KEY (`id`),
  UNIQUE KEY `contract_id` (`contract_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

DROP TABLE IF EXISTS `admin_logs`;
CREATE TABLE `admin_logs` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `date` varchar(20) NOT NULL,
  `admin_email` varchar(255) NOT NULL,
  `action` varchar(100) NOT NULL,
  `details` text DEFAULT NULL,
  `ip` varchar(50) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

DROP TABLE IF EXISTS `settings`;
CREATE TABLE `settings` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `key` varchar(100) NOT NULL,
  `value` text DEFAULT NULL,
  `updated_at` varchar(20) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `key` (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `settings` (`key`, `value`, `updated_at`) VALUES
('commission_rate', '5', NOW()),
('site_name', 'АрхАнгел', NOW()),
('site_url', 'https://dayrabotchku.rf', NOW()),
('admin_email', 'astra@kpresort-friend.ru', NOW()),
('max_file_size', '10485760', NOW());