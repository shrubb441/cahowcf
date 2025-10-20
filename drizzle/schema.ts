import {
  boolean,
  datetime,
  int,
  mysqlEnum,
  mysqlTable,
  text,
  varchar,
  index,
} from "drizzle-orm/mysql-core";

/**
 * Core user table backing auth flow.
 * Extended with freelancer-specific fields for marketplace functionality.
 */
export const users = mysqlTable("users", {
  id: varchar("id", { length: 64 }).primaryKey(),
  name: text("name"),
  email: varchar("email", { length: 320 }),
  loginMethod: varchar("loginMethod", { length: 64 }),
  role: mysqlEnum("role", ["user", "admin"]).default("user").notNull(),
  
  // Marketplace-specific fields
  userType: mysqlEnum("userType", ["client", "freelancer", "both"]).default("client").notNull(),
  bio: text("bio"),
  avatar: varchar("avatar", { length: 512 }),
  location: varchar("location", { length: 255 }),
  website: varchar("website", { length: 512 }),
  phone: varchar("phone", { length: 50 }),
  
  // Freelancer-specific fields
  title: varchar("title", { length: 255 }), // Professional title
  hourlyRate: int("hourlyRate"), // in cents
  skills: text("skills"), // JSON array of skills
  portfolio: text("portfolio"), // JSON array of portfolio items
  featured: boolean("featured").default(false),
  verified: boolean("verified").default(false),
  
  // Stats
  completedJobs: int("completedJobs").default(0),
  rating: int("rating").default(0), // Average rating * 100 (e.g., 450 = 4.5 stars)
  reviewCount: int("reviewCount").default(0),
  
  createdAt: datetime("createdAt").$defaultFn(() => new Date()),
  lastSignedIn: datetime("lastSignedIn").$defaultFn(() => new Date()),
}, (table) => ({
  featuredIdx: index("featured_idx").on(table.featured),
  userTypeIdx: index("user_type_idx").on(table.userType),
}));

export type User = typeof users.$inferSelect;
export type InsertUser = typeof users.$inferInsert;

/**
 * Categories for jobs and services
 */
export const categories = mysqlTable("categories", {
  id: int("id").primaryKey().autoincrement(),
  name: varchar("name", { length: 255 }).notNull(),
  slug: varchar("slug", { length: 255 }).notNull().unique(),
  description: text("description"),
  icon: varchar("icon", { length: 100 }), // Icon name or emoji
  parentId: int("parentId"), // For subcategories
  createdAt: datetime("createdAt").$defaultFn(() => new Date()),
}, (table) => ({
  slugIdx: index("slug_idx").on(table.slug),
  parentIdx: index("parent_idx").on(table.parentId),
}));

export type Category = typeof categories.$inferSelect;
export type InsertCategory = typeof categories.$inferInsert;

/**
 * Job postings by clients
 */
export const jobs = mysqlTable("jobs", {
  id: int("id").primaryKey().autoincrement(),
  userId: varchar("userId", { length: 64 }).notNull(), // Client who posted
  title: varchar("title", { length: 500 }).notNull(),
  description: text("description").notNull(),
  categoryId: int("categoryId"),
  
  // Job details
  budget: int("budget"), // in cents, null if not specified
  budgetType: mysqlEnum("budgetType", ["fixed", "hourly"]).default("fixed"),
  duration: varchar("duration", { length: 100 }), // e.g., "1-2 weeks", "3+ months"
  experienceLevel: mysqlEnum("experienceLevel", ["entry", "intermediate", "expert"]).default("intermediate"),
  
  // Location
  location: varchar("location", { length: 255 }),
  remote: boolean("remote").default(true),
  
  // Status
  status: mysqlEnum("status", ["open", "in_progress", "completed", "cancelled"]).default("open").notNull(),
  featured: boolean("featured").default(false),
  
  // Attachments
  attachments: text("attachments"), // JSON array of file URLs
  
  // Metadata
  views: int("views").default(0),
  bidCount: int("bidCount").default(0),
  
  createdAt: datetime("createdAt").$defaultFn(() => new Date()),
  updatedAt: datetime("updatedAt").$defaultFn(() => new Date()),
  closedAt: datetime("closedAt"),
}, (table) => ({
  userIdx: index("user_idx").on(table.userId),
  categoryIdx: index("category_idx").on(table.categoryId),
  statusIdx: index("status_idx").on(table.status),
  featuredIdx: index("featured_idx").on(table.featured),
  createdIdx: index("created_idx").on(table.createdAt),
}));

export type Job = typeof jobs.$inferSelect;
export type InsertJob = typeof jobs.$inferInsert;

/**
 * Services offered by freelancers (like Fiverr gigs)
 */
export const services = mysqlTable("services", {
  id: int("id").primaryKey().autoincrement(),
  userId: varchar("userId", { length: 64 }).notNull(), // Freelancer offering service
  title: varchar("title", { length: 500 }).notNull(),
  description: text("description").notNull(),
  categoryId: int("categoryId"),
  
  // Pricing
  price: int("price").notNull(), // in cents
  priceType: mysqlEnum("priceType", ["fixed", "hourly"]).default("fixed"),
  
  // Service details
  deliveryTime: int("deliveryTime"), // in days
  revisions: int("revisions"), // number of revisions included
  
  // Media
  images: text("images"), // JSON array of image URLs
  
  // Status
  active: boolean("active").default(true),
  featured: boolean("featured").default(false),
  
  // Stats
  orders: int("orders").default(0),
  rating: int("rating").default(0), // Average rating * 100
  reviewCount: int("reviewCount").default(0),
  
  createdAt: datetime("createdAt").$defaultFn(() => new Date()),
  updatedAt: datetime("updatedAt").$defaultFn(() => new Date()),
}, (table) => ({
  userIdx: index("user_idx").on(table.userId),
  categoryIdx: index("category_idx").on(table.categoryId),
  activeIdx: index("active_idx").on(table.active),
  featuredIdx: index("featured_idx").on(table.featured),
}));

export type Service = typeof services.$inferSelect;
export type InsertService = typeof services.$inferInsert;

/**
 * Bids on jobs by freelancers
 */
export const bids = mysqlTable("bids", {
  id: int("id").primaryKey().autoincrement(),
  jobId: int("jobId").notNull(),
  userId: varchar("userId", { length: 64 }).notNull(), // Freelancer bidding
  
  // Bid details
  amount: int("amount").notNull(), // in cents
  deliveryTime: int("deliveryTime"), // in days
  coverLetter: text("coverLetter").notNull(),
  
  // Status
  status: mysqlEnum("status", ["pending", "accepted", "rejected", "withdrawn"]).default("pending").notNull(),
  
  createdAt: datetime("createdAt").$defaultFn(() => new Date()),
  updatedAt: datetime("updatedAt").$defaultFn(() => new Date()),
}, (table) => ({
  jobIdx: index("job_idx").on(table.jobId),
  userIdx: index("user_idx").on(table.userId),
  statusIdx: index("status_idx").on(table.status),
}));

export type Bid = typeof bids.$inferSelect;
export type InsertBid = typeof bids.$inferInsert;

/**
 * Reviews and ratings
 */
export const reviews = mysqlTable("reviews", {
  id: int("id").primaryKey().autoincrement(),
  
  // What's being reviewed
  reviewType: mysqlEnum("reviewType", ["job", "service"]).notNull(),
  jobId: int("jobId"),
  serviceId: int("serviceId"),
  
  // Who's reviewing whom
  fromUserId: varchar("fromUserId", { length: 64 }).notNull(), // Reviewer
  toUserId: varchar("toUserId", { length: 64 }).notNull(), // Reviewed
  
  // Review content
  rating: int("rating").notNull(), // 1-5 stars
  comment: text("comment"),
  
  createdAt: datetime("createdAt").$defaultFn(() => new Date()),
}, (table) => ({
  jobIdx: index("job_idx").on(table.jobId),
  serviceIdx: index("service_idx").on(table.serviceId),
  toUserIdx: index("to_user_idx").on(table.toUserId),
}));

export type Review = typeof reviews.$inferSelect;
export type InsertReview = typeof reviews.$inferInsert;

/**
 * Messages between users
 */
export const messages = mysqlTable("messages", {
  id: int("id").primaryKey().autoincrement(),
  fromUserId: varchar("fromUserId", { length: 64 }).notNull(),
  toUserId: varchar("toUserId", { length: 64 }).notNull(),
  
  // Context
  jobId: int("jobId"),
  bidId: int("bidId"),
  serviceId: int("serviceId"),
  
  // Content
  content: text("content").notNull(),
  attachments: text("attachments"), // JSON array of file URLs
  
  // Status
  read: boolean("read").default(false),
  
  createdAt: datetime("createdAt").$defaultFn(() => new Date()),
}, (table) => ({
  fromUserIdx: index("from_user_idx").on(table.fromUserId),
  toUserIdx: index("to_user_idx").on(table.toUserId),
  jobIdx: index("job_idx").on(table.jobId),
  bidIdx: index("bid_idx").on(table.bidId),
}));

export type Message = typeof messages.$inferSelect;
export type InsertMessage = typeof messages.$inferInsert;

/**
 * Saved/favorited items
 */
export const favorites = mysqlTable("favorites", {
  id: int("id").primaryKey().autoincrement(),
  userId: varchar("userId", { length: 64 }).notNull(),
  
  favoriteType: mysqlEnum("favoriteType", ["job", "service", "freelancer"]).notNull(),
  jobId: int("jobId"),
  serviceId: int("serviceId"),
  freelancerId: varchar("freelancerId", { length: 64 }),
  
  createdAt: datetime("createdAt").$defaultFn(() => new Date()),
}, (table) => ({
  userIdx: index("user_idx").on(table.userId),
  jobIdx: index("job_idx").on(table.jobId),
  serviceIdx: index("service_idx").on(table.serviceId),
}));

export type Favorite = typeof favorites.$inferSelect;
export type InsertFavorite = typeof favorites.$inferInsert;

