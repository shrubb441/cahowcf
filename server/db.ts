import { and, desc, eq, like, or, sql } from "drizzle-orm";
import { drizzle } from "drizzle-orm/mysql2";
import {
  bids,
  categories,
  favorites,
  InsertBid,
  InsertCategory,
  InsertFavorite,
  InsertJob,
  InsertMessage,
  InsertReview,
  InsertService,
  InsertUser,
  jobs,
  messages,
  reviews,
  services,
  users,
} from "../drizzle/schema";
import { ENV } from "./_core/env";

let _db: ReturnType<typeof drizzle> | null = null;

export async function getDb() {
  if (!_db && process.env.DATABASE_URL) {
    try {
      _db = drizzle(process.env.DATABASE_URL);
    } catch (error) {
      console.warn("[Database] Failed to connect:", error);
      _db = null;
    }
  }
  return _db;
}

// ============ USER OPERATIONS ============

export async function upsertUser(user: InsertUser): Promise<void> {
  if (!user.id) {
    throw new Error("User ID is required for upsert");
  }

  const db = await getDb();
  if (!db) {
    console.warn("[Database] Cannot upsert user: database not available");
    return;
  }

  try {
    const values: InsertUser = {
      id: user.id,
    };
    const updateSet: Record<string, unknown> = {};

    const textFields = ["name", "email", "loginMethod", "bio", "avatar", "location", "website", "phone", "title", "skills", "portfolio"] as const;
    type TextField = (typeof textFields)[number];

    const assignNullable = (field: TextField) => {
      const value = user[field];
      if (value === undefined) return;
      const normalized = value ?? null;
      values[field] = normalized;
      updateSet[field] = normalized;
    };

    textFields.forEach(assignNullable);

    if (user.lastSignedIn !== undefined) {
      values.lastSignedIn = user.lastSignedIn;
      updateSet.lastSignedIn = user.lastSignedIn;
    }
    
    if (user.userType !== undefined) {
      values.userType = user.userType;
      updateSet.userType = user.userType;
    }
    
    if (user.hourlyRate !== undefined) {
      values.hourlyRate = user.hourlyRate;
      updateSet.hourlyRate = user.hourlyRate;
    }
    
    if (user.role === undefined) {
      if (user.id === ENV.ownerId) {
        user.role = "admin";
        values.role = "admin";
        updateSet.role = "admin";
      }
    }

    if (Object.keys(updateSet).length === 0) {
      updateSet.lastSignedIn = new Date();
    }

    await db.insert(users).values(values).onDuplicateKeyUpdate({
      set: updateSet,
    });
  } catch (error) {
    console.error("[Database] Failed to upsert user:", error);
    throw error;
  }
}

export async function getUser(id: string) {
  const db = await getDb();
  if (!db) return undefined;

  const result = await db.select().from(users).where(eq(users.id, id)).limit(1);
  return result.length > 0 ? result[0] : undefined;
}

export async function updateUserProfile(id: string, data: Partial<InsertUser>) {
  const db = await getDb();
  if (!db) return null;

  await db.update(users).set(data).where(eq(users.id, id));
  return getUser(id);
}

export async function getFeaturedFreelancers(limit: number = 10) {
  const db = await getDb();
  if (!db) return [];

  return db
    .select()
    .from(users)
    .where(and(eq(users.featured, true), or(eq(users.userType, "freelancer"), eq(users.userType, "both"))))
    .orderBy(desc(users.rating))
    .limit(limit);
}

export async function searchFreelancers(query: string, limit: number = 20) {
  const db = await getDb();
  if (!db) return [];

  return db
    .select()
    .from(users)
    .where(
      and(
        or(eq(users.userType, "freelancer"), eq(users.userType, "both")),
        or(like(users.name, `%${query}%`), like(users.title, `%${query}%`), like(users.skills, `%${query}%`))
      )
    )
    .limit(limit);
}

// ============ CATEGORY OPERATIONS ============

export async function getAllCategories() {
  const db = await getDb();
  if (!db) return [];

  return db.select().from(categories).orderBy(categories.name);
}

export async function createCategory(data: InsertCategory) {
  const db = await getDb();
  if (!db) return null;

  const result = await db.insert(categories).values(data);
  return Number((result as any).insertId);
}

// ============ JOB OPERATIONS ============

export async function createJob(data: InsertJob) {
  const db = await getDb();
  if (!db) return null;

  const result = await db.insert(jobs).values(data);
  return Number((result as any).insertId);
}

export async function getJob(id: number) {
  const db = await getDb();
  if (!db) return null;

  const result = await db.select().from(jobs).where(eq(jobs.id, id)).limit(1);
  return result.length > 0 ? result[0] : null;
}

export async function getJobWithUser(id: number) {
  const db = await getDb();
  if (!db) return null;

  const result = await db
    .select({
      job: jobs,
      user: users,
    })
    .from(jobs)
    .leftJoin(users, eq(jobs.userId, users.id))
    .where(eq(jobs.id, id))
    .limit(1);

  return result.length > 0 ? result[0] : null;
}

export async function getRecentJobs(limit: number = 20) {
  const db = await getDb();
  if (!db) return [];

  return db
    .select({
      job: jobs,
      user: users,
    })
    .from(jobs)
    .leftJoin(users, eq(jobs.userId, users.id))
    .where(eq(jobs.status, "open"))
    .orderBy(desc(jobs.createdAt))
    .limit(limit);
}

export async function getUserJobs(userId: string) {
  const db = await getDb();
  if (!db) return [];

  return db.select().from(jobs).where(eq(jobs.userId, userId)).orderBy(desc(jobs.createdAt));
}

export async function updateJob(id: number, data: Partial<InsertJob>) {
  const db = await getDb();
  if (!db) return null;

  await db.update(jobs).set(data).where(eq(jobs.id, id));
  return getJob(id);
}

export async function incrementJobViews(id: number) {
  const db = await getDb();
  if (!db) return;

  await db.update(jobs).set({ views: sql`${jobs.views} + 1` }).where(eq(jobs.id, id));
}

export async function searchJobs(query: string, categoryId?: number, limit: number = 20) {
  const db = await getDb();
  if (!db) return [];

  const conditions = [eq(jobs.status, "open")];

  if (query) {
    conditions.push(or(like(jobs.title, `%${query}%`), like(jobs.description, `%${query}%`)) as any);
  }

  if (categoryId) {
    conditions.push(eq(jobs.categoryId, categoryId));
  }

  return db
    .select({
      job: jobs,
      user: users,
    })
    .from(jobs)
    .leftJoin(users, eq(jobs.userId, users.id))
    .where(and(...conditions))
    .orderBy(desc(jobs.createdAt))
    .limit(limit);
}

// ============ SERVICE OPERATIONS ============

export async function createService(data: InsertService) {
  const db = await getDb();
  if (!db) return null;

  const result = await db.insert(services).values(data);
  return Number((result as any).insertId);
}

export async function getService(id: number) {
  const db = await getDb();
  if (!db) return null;

  const result = await db.select().from(services).where(eq(services.id, id)).limit(1);
  return result.length > 0 ? result[0] : null;
}

export async function getServiceWithUser(id: number) {
  const db = await getDb();
  if (!db) return null;

  const result = await db
    .select({
      service: services,
      user: users,
    })
    .from(services)
    .leftJoin(users, eq(services.userId, users.id))
    .where(eq(services.id, id))
    .limit(1);

  return result.length > 0 ? result[0] : null;
}

export async function getFeaturedServices(limit: number = 10) {
  const db = await getDb();
  if (!db) return [];

  return db
    .select({
      service: services,
      user: users,
    })
    .from(services)
    .leftJoin(users, eq(services.userId, users.id))
    .where(and(eq(services.active, true), eq(services.featured, true)))
    .orderBy(desc(services.rating))
    .limit(limit);
}

export async function getUserServices(userId: string) {
  const db = await getDb();
  if (!db) return [];

  return db.select().from(services).where(eq(services.userId, userId)).orderBy(desc(services.createdAt));
}

export async function searchServices(query: string, categoryId?: number, limit: number = 20) {
  const db = await getDb();
  if (!db) return [];

  const conditions = [eq(services.active, true)];

  if (query) {
    conditions.push(or(like(services.title, `%${query}%`), like(services.description, `%${query}%`)) as any);
  }

  if (categoryId) {
    conditions.push(eq(services.categoryId, categoryId));
  }

  return db
    .select({
      service: services,
      user: users,
    })
    .from(services)
    .leftJoin(users, eq(services.userId, users.id))
    .where(and(...conditions))
    .orderBy(desc(services.createdAt))
    .limit(limit);
}

// ============ BID OPERATIONS ============

export async function createBid(data: InsertBid) {
  const db = await getDb();
  if (!db) return null;

  const result = await db.insert(bids).values(data);
  
  // Increment bid count on job
  await db.update(jobs).set({ bidCount: sql`${jobs.bidCount} + 1` }).where(eq(jobs.id, data.jobId));
  
  return Number((result as any).insertId);
}

export async function getJobBids(jobId: number) {
  const db = await getDb();
  if (!db) return [];

  return db
    .select({
      bid: bids,
      user: users,
    })
    .from(bids)
    .leftJoin(users, eq(bids.userId, users.id))
    .where(eq(bids.jobId, jobId))
    .orderBy(desc(bids.createdAt));
}

export async function getUserBids(userId: string) {
  const db = await getDb();
  if (!db) return [];

  return db
    .select({
      bid: bids,
      job: jobs,
    })
    .from(bids)
    .leftJoin(jobs, eq(bids.jobId, jobs.id))
    .where(eq(bids.userId, userId))
    .orderBy(desc(bids.createdAt));
}

export async function updateBidStatus(id: number, status: "pending" | "accepted" | "rejected" | "withdrawn") {
  const db = await getDb();
  if (!db) return null;

  await db.update(bids).set({ status }).where(eq(bids.id, id));
  
  // If accepted, update job status
  if (status === "accepted") {
    const bid = await db.select().from(bids).where(eq(bids.id, id)).limit(1);
    if (bid.length > 0) {
      await db.update(jobs).set({ status: "in_progress" }).where(eq(jobs.id, bid[0].jobId));
    }
  }
  
  return id;
}

// ============ REVIEW OPERATIONS ============

export async function createReview(data: InsertReview) {
  const db = await getDb();
  if (!db) return null;

  const result = await db.insert(reviews).values(data);
  
  // Update user rating
  const userReviews = await db.select().from(reviews).where(eq(reviews.toUserId, data.toUserId));
  const avgRating = userReviews.reduce((sum, r) => sum + r.rating, 0) / userReviews.length;
  
  await db
    .update(users)
    .set({
      rating: Math.round(avgRating * 100),
      reviewCount: userReviews.length,
    })
    .where(eq(users.id, data.toUserId));
  
  return Number((result as any).insertId);
}

export async function getUserReviews(userId: string) {
  const db = await getDb();
  if (!db) return [];

  return db
    .select({
      review: reviews,
      fromUser: users,
    })
    .from(reviews)
    .leftJoin(users, eq(reviews.fromUserId, users.id))
    .where(eq(reviews.toUserId, userId))
    .orderBy(desc(reviews.createdAt));
}

// ============ MESSAGE OPERATIONS ============

export async function createMessage(data: InsertMessage) {
  const db = await getDb();
  if (!db) return null;

  const result = await db.insert(messages).values(data);
  return Number((result as any).insertId);
}

export async function getUserMessages(userId: string) {
  const db = await getDb();
  if (!db) return [];

  return db
    .select()
    .from(messages)
    .where(or(eq(messages.fromUserId, userId), eq(messages.toUserId, userId)))
    .orderBy(desc(messages.createdAt));
}

export async function getConversation(user1: string, user2: string) {
  const db = await getDb();
  if (!db) return [];

  return db
    .select()
    .from(messages)
    .where(
      or(
        and(eq(messages.fromUserId, user1), eq(messages.toUserId, user2)),
        and(eq(messages.fromUserId, user2), eq(messages.toUserId, user1))
      )
    )
    .orderBy(messages.createdAt);
}

export async function markMessageAsRead(id: number) {
  const db = await getDb();
  if (!db) return;

  await db.update(messages).set({ read: true }).where(eq(messages.id, id));
}

// ============ FAVORITE OPERATIONS ============

export async function createFavorite(data: InsertFavorite) {
  const db = await getDb();
  if (!db) return null;

  const result = await db.insert(favorites).values(data);
  return Number((result as any).insertId);
}

export async function getUserFavorites(userId: string) {
  const db = await getDb();
  if (!db) return [];

  return db.select().from(favorites).where(eq(favorites.userId, userId)).orderBy(desc(favorites.createdAt));
}

export async function removeFavorite(id: number) {
  const db = await getDb();
  if (!db) return;

  await db.delete(favorites).where(eq(favorites.id, id));
}

