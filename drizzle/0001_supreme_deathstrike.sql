CREATE TABLE `bids` (
	`id` int AUTO_INCREMENT NOT NULL,
	`jobId` int NOT NULL,
	`userId` varchar(64) NOT NULL,
	`amount` int NOT NULL,
	`deliveryTime` int,
	`coverLetter` text NOT NULL,
	`status` enum('pending','accepted','rejected','withdrawn') NOT NULL DEFAULT 'pending',
	`createdAt` datetime,
	`updatedAt` datetime,
	CONSTRAINT `bids_id` PRIMARY KEY(`id`)
);
--> statement-breakpoint
CREATE TABLE `categories` (
	`id` int AUTO_INCREMENT NOT NULL,
	`name` varchar(255) NOT NULL,
	`slug` varchar(255) NOT NULL,
	`description` text,
	`icon` varchar(100),
	`parentId` int,
	`createdAt` datetime,
	CONSTRAINT `categories_id` PRIMARY KEY(`id`),
	CONSTRAINT `categories_slug_unique` UNIQUE(`slug`)
);
--> statement-breakpoint
CREATE TABLE `favorites` (
	`id` int AUTO_INCREMENT NOT NULL,
	`userId` varchar(64) NOT NULL,
	`favoriteType` enum('job','service','freelancer') NOT NULL,
	`jobId` int,
	`serviceId` int,
	`freelancerId` varchar(64),
	`createdAt` datetime,
	CONSTRAINT `favorites_id` PRIMARY KEY(`id`)
);
--> statement-breakpoint
CREATE TABLE `jobs` (
	`id` int AUTO_INCREMENT NOT NULL,
	`userId` varchar(64) NOT NULL,
	`title` varchar(500) NOT NULL,
	`description` text NOT NULL,
	`categoryId` int,
	`budget` int,
	`budgetType` enum('fixed','hourly') DEFAULT 'fixed',
	`duration` varchar(100),
	`experienceLevel` enum('entry','intermediate','expert') DEFAULT 'intermediate',
	`location` varchar(255),
	`remote` boolean DEFAULT true,
	`status` enum('open','in_progress','completed','cancelled') NOT NULL DEFAULT 'open',
	`featured` boolean DEFAULT false,
	`attachments` text,
	`views` int DEFAULT 0,
	`bidCount` int DEFAULT 0,
	`createdAt` datetime,
	`updatedAt` datetime,
	`closedAt` datetime,
	CONSTRAINT `jobs_id` PRIMARY KEY(`id`)
);
--> statement-breakpoint
CREATE TABLE `messages` (
	`id` int AUTO_INCREMENT NOT NULL,
	`fromUserId` varchar(64) NOT NULL,
	`toUserId` varchar(64) NOT NULL,
	`jobId` int,
	`bidId` int,
	`serviceId` int,
	`content` text NOT NULL,
	`attachments` text,
	`read` boolean DEFAULT false,
	`createdAt` datetime,
	CONSTRAINT `messages_id` PRIMARY KEY(`id`)
);
--> statement-breakpoint
CREATE TABLE `reviews` (
	`id` int AUTO_INCREMENT NOT NULL,
	`reviewType` enum('job','service') NOT NULL,
	`jobId` int,
	`serviceId` int,
	`fromUserId` varchar(64) NOT NULL,
	`toUserId` varchar(64) NOT NULL,
	`rating` int NOT NULL,
	`comment` text,
	`createdAt` datetime,
	CONSTRAINT `reviews_id` PRIMARY KEY(`id`)
);
--> statement-breakpoint
CREATE TABLE `services` (
	`id` int AUTO_INCREMENT NOT NULL,
	`userId` varchar(64) NOT NULL,
	`title` varchar(500) NOT NULL,
	`description` text NOT NULL,
	`categoryId` int,
	`price` int NOT NULL,
	`priceType` enum('fixed','hourly') DEFAULT 'fixed',
	`deliveryTime` int,
	`revisions` int,
	`images` text,
	`active` boolean DEFAULT true,
	`featured` boolean DEFAULT false,
	`orders` int DEFAULT 0,
	`rating` int DEFAULT 0,
	`reviewCount` int DEFAULT 0,
	`createdAt` datetime,
	`updatedAt` datetime,
	CONSTRAINT `services_id` PRIMARY KEY(`id`)
);
--> statement-breakpoint
ALTER TABLE `users` MODIFY COLUMN `createdAt` datetime;--> statement-breakpoint
ALTER TABLE `users` MODIFY COLUMN `lastSignedIn` datetime;--> statement-breakpoint
ALTER TABLE `users` ADD `userType` enum('client','freelancer','both') DEFAULT 'client' NOT NULL;--> statement-breakpoint
ALTER TABLE `users` ADD `bio` text;--> statement-breakpoint
ALTER TABLE `users` ADD `avatar` varchar(512);--> statement-breakpoint
ALTER TABLE `users` ADD `location` varchar(255);--> statement-breakpoint
ALTER TABLE `users` ADD `website` varchar(512);--> statement-breakpoint
ALTER TABLE `users` ADD `phone` varchar(50);--> statement-breakpoint
ALTER TABLE `users` ADD `title` varchar(255);--> statement-breakpoint
ALTER TABLE `users` ADD `hourlyRate` int;--> statement-breakpoint
ALTER TABLE `users` ADD `skills` text;--> statement-breakpoint
ALTER TABLE `users` ADD `portfolio` text;--> statement-breakpoint
ALTER TABLE `users` ADD `featured` boolean DEFAULT false;--> statement-breakpoint
ALTER TABLE `users` ADD `verified` boolean DEFAULT false;--> statement-breakpoint
ALTER TABLE `users` ADD `completedJobs` int DEFAULT 0;--> statement-breakpoint
ALTER TABLE `users` ADD `rating` int DEFAULT 0;--> statement-breakpoint
ALTER TABLE `users` ADD `reviewCount` int DEFAULT 0;--> statement-breakpoint
CREATE INDEX `job_idx` ON `bids` (`jobId`);--> statement-breakpoint
CREATE INDEX `user_idx` ON `bids` (`userId`);--> statement-breakpoint
CREATE INDEX `status_idx` ON `bids` (`status`);--> statement-breakpoint
CREATE INDEX `slug_idx` ON `categories` (`slug`);--> statement-breakpoint
CREATE INDEX `parent_idx` ON `categories` (`parentId`);--> statement-breakpoint
CREATE INDEX `user_idx` ON `favorites` (`userId`);--> statement-breakpoint
CREATE INDEX `job_idx` ON `favorites` (`jobId`);--> statement-breakpoint
CREATE INDEX `service_idx` ON `favorites` (`serviceId`);--> statement-breakpoint
CREATE INDEX `user_idx` ON `jobs` (`userId`);--> statement-breakpoint
CREATE INDEX `category_idx` ON `jobs` (`categoryId`);--> statement-breakpoint
CREATE INDEX `status_idx` ON `jobs` (`status`);--> statement-breakpoint
CREATE INDEX `featured_idx` ON `jobs` (`featured`);--> statement-breakpoint
CREATE INDEX `created_idx` ON `jobs` (`createdAt`);--> statement-breakpoint
CREATE INDEX `from_user_idx` ON `messages` (`fromUserId`);--> statement-breakpoint
CREATE INDEX `to_user_idx` ON `messages` (`toUserId`);--> statement-breakpoint
CREATE INDEX `job_idx` ON `messages` (`jobId`);--> statement-breakpoint
CREATE INDEX `bid_idx` ON `messages` (`bidId`);--> statement-breakpoint
CREATE INDEX `job_idx` ON `reviews` (`jobId`);--> statement-breakpoint
CREATE INDEX `service_idx` ON `reviews` (`serviceId`);--> statement-breakpoint
CREATE INDEX `to_user_idx` ON `reviews` (`toUserId`);--> statement-breakpoint
CREATE INDEX `user_idx` ON `services` (`userId`);--> statement-breakpoint
CREATE INDEX `category_idx` ON `services` (`categoryId`);--> statement-breakpoint
CREATE INDEX `active_idx` ON `services` (`active`);--> statement-breakpoint
CREATE INDEX `featured_idx` ON `services` (`featured`);--> statement-breakpoint
CREATE INDEX `featured_idx` ON `users` (`featured`);--> statement-breakpoint
CREATE INDEX `user_type_idx` ON `users` (`userType`);