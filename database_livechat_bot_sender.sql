-- Run once if chat_messages.sender has no 'bot' value (older installs).
ALTER TABLE `chat_messages`
  MODIFY COLUMN `sender` ENUM('customer','admin','bot') NOT NULL DEFAULT 'customer';
