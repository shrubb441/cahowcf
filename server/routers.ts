import { TRPCError } from "@trpc/server";
import { z } from "zod";
import { COOKIE_NAME } from "@shared/const";
import { getSessionCookieOptions } from "./_core/cookies";
import { systemRouter } from "./_core/systemRouter";
import { protectedProcedure, publicProcedure, router } from "./_core/trpc";
import * as db from "./db";

export const appRouter = router({
  system: systemRouter,

  auth: router({
    me: publicProcedure.query(opts => opts.ctx.user),
    logout: publicProcedure.mutation(({ ctx }) => {
      const cookieOptions = getSessionCookieOptions(ctx.req);
      ctx.res.clearCookie(COOKIE_NAME, { ...cookieOptions, maxAge: -1 });
      return {
        success: true,
      } as const;
    }),
  }),

  users: router({
    updateProfile: protectedProcedure
      .input(
        z.object({
          name: z.string().optional(),
          bio: z.string().optional(),
          avatar: z.string().optional(),
          location: z.string().optional(),
          website: z.string().optional(),
          phone: z.string().optional(),
          title: z.string().optional(),
          hourlyRate: z.number().optional(),
          skills: z.string().optional(),
          portfolio: z.string().optional(),
          userType: z.enum(["client", "freelancer", "both"]).optional(),
        })
      )
      .mutation(async ({ ctx, input }) => {
        return db.updateUserProfile(ctx.user.id, input);
      }),

    getProfile: publicProcedure.input(z.object({ userId: z.string() })).query(async ({ input }) => {
      return db.getUser(input.userId);
    }),

    getFeaturedFreelancers: publicProcedure
      .input(z.object({ limit: z.number().default(10) }))
      .query(async ({ input }) => {
        return db.getFeaturedFreelancers(input.limit);
      }),

    searchFreelancers: publicProcedure
      .input(z.object({ query: z.string(), limit: z.number().default(20) }))
      .query(async ({ input }) => {
        return db.searchFreelancers(input.query, input.limit);
      }),
  }),

  categories: router({
    getAll: publicProcedure.query(async () => {
      return db.getAllCategories();
    }),

    create: protectedProcedure
      .input(
        z.object({
          name: z.string(),
          slug: z.string(),
          description: z.string().optional(),
          icon: z.string().optional(),
          parentId: z.number().optional(),
        })
      )
      .mutation(async ({ input }) => {
        return db.createCategory(input);
      }),
  }),

  jobs: router({
    create: protectedProcedure
      .input(
        z.object({
          title: z.string(),
          description: z.string(),
          categoryId: z.number().optional(),
          budget: z.number().optional(),
          budgetType: z.enum(["fixed", "hourly"]).default("fixed"),
          duration: z.string().optional(),
          experienceLevel: z.enum(["entry", "intermediate", "expert"]).default("intermediate"),
          location: z.string().optional(),
          remote: z.boolean().default(true),
          attachments: z.string().optional(),
        })
      )
      .mutation(async ({ ctx, input }) => {
        return db.createJob({
          ...input,
          userId: ctx.user.id,
        });
      }),

    getById: publicProcedure.input(z.object({ id: z.number() })).query(async ({ input }) => {
      const job = await db.getJobWithUser(input.id);
      if (!job) throw new TRPCError({ code: "NOT_FOUND", message: "Job not found" });
      
      // Increment views
      await db.incrementJobViews(input.id);
      
      return job;
    }),

    getRecent: publicProcedure.input(z.object({ limit: z.number().default(20) })).query(async ({ input }) => {
      return db.getRecentJobs(input.limit);
    }),

    getUserJobs: protectedProcedure.query(async ({ ctx }) => {
      return db.getUserJobs(ctx.user.id);
    }),

    update: protectedProcedure
      .input(
        z.object({
          id: z.number(),
          title: z.string().optional(),
          description: z.string().optional(),
          categoryId: z.number().optional(),
          budget: z.number().optional(),
          budgetType: z.enum(["fixed", "hourly"]).optional(),
          duration: z.string().optional(),
          experienceLevel: z.enum(["entry", "intermediate", "expert"]).optional(),
          location: z.string().optional(),
          remote: z.boolean().optional(),
          status: z.enum(["open", "in_progress", "completed", "cancelled"]).optional(),
          attachments: z.string().optional(),
        })
      )
      .mutation(async ({ ctx, input }) => {
        const { id, ...data } = input;
        const job = await db.getJob(id);
        
        if (!job) throw new TRPCError({ code: "NOT_FOUND", message: "Job not found" });
        if (job.userId !== ctx.user.id) throw new TRPCError({ code: "FORBIDDEN", message: "Not authorized" });
        
        return db.updateJob(id, data);
      }),

    search: publicProcedure
      .input(
        z.object({
          query: z.string().default(""),
          categoryId: z.number().optional(),
          limit: z.number().default(20),
        })
      )
      .query(async ({ input }) => {
        return db.searchJobs(input.query, input.categoryId, input.limit);
      }),
  }),

  services: router({
    create: protectedProcedure
      .input(
        z.object({
          title: z.string(),
          description: z.string(),
          categoryId: z.number().optional(),
          price: z.number(),
          priceType: z.enum(["fixed", "hourly"]).default("fixed"),
          deliveryTime: z.number().optional(),
          revisions: z.number().optional(),
          images: z.string().optional(),
        })
      )
      .mutation(async ({ ctx, input }) => {
        return db.createService({
          ...input,
          userId: ctx.user.id,
        });
      }),

    getById: publicProcedure.input(z.object({ id: z.number() })).query(async ({ input }) => {
      const service = await db.getServiceWithUser(input.id);
      if (!service) throw new TRPCError({ code: "NOT_FOUND", message: "Service not found" });
      return service;
    }),

    getFeatured: publicProcedure.input(z.object({ limit: z.number().default(10) })).query(async ({ input }) => {
      return db.getFeaturedServices(input.limit);
    }),

    getUserServices: protectedProcedure.query(async ({ ctx }) => {
      return db.getUserServices(ctx.user.id);
    }),

    search: publicProcedure
      .input(
        z.object({
          query: z.string().default(""),
          categoryId: z.number().optional(),
          limit: z.number().default(20),
        })
      )
      .query(async ({ input }) => {
        return db.searchServices(input.query, input.categoryId, input.limit);
      }),
  }),

  bids: router({
    create: protectedProcedure
      .input(
        z.object({
          jobId: z.number(),
          amount: z.number(),
          deliveryTime: z.number().optional(),
          coverLetter: z.string(),
        })
      )
      .mutation(async ({ ctx, input }) => {
        return db.createBid({
          ...input,
          userId: ctx.user.id,
        });
      }),

    getJobBids: publicProcedure.input(z.object({ jobId: z.number() })).query(async ({ input }) => {
      return db.getJobBids(input.jobId);
    }),

    getUserBids: protectedProcedure.query(async ({ ctx }) => {
      return db.getUserBids(ctx.user.id);
    }),

    updateStatus: protectedProcedure
      .input(
        z.object({
          id: z.number(),
          status: z.enum(["pending", "accepted", "rejected", "withdrawn"]),
        })
      )
      .mutation(async ({ ctx, input }) => {
        // TODO: Add authorization check (only job owner can accept/reject, only bidder can withdraw)
        return db.updateBidStatus(input.id, input.status);
      }),
  }),

  reviews: router({
    create: protectedProcedure
      .input(
        z.object({
          reviewType: z.enum(["job", "service"]),
          jobId: z.number().optional(),
          serviceId: z.number().optional(),
          toUserId: z.string(),
          rating: z.number().min(1).max(5),
          comment: z.string().optional(),
        })
      )
      .mutation(async ({ ctx, input }) => {
        return db.createReview({
          ...input,
          fromUserId: ctx.user.id,
        });
      }),

    getUserReviews: publicProcedure.input(z.object({ userId: z.string() })).query(async ({ input }) => {
      return db.getUserReviews(input.userId);
    }),
  }),

  messages: router({
    send: protectedProcedure
      .input(
        z.object({
          toUserId: z.string(),
          content: z.string(),
          jobId: z.number().optional(),
          bidId: z.number().optional(),
          serviceId: z.number().optional(),
          attachments: z.string().optional(),
        })
      )
      .mutation(async ({ ctx, input }) => {
        return db.createMessage({
          ...input,
          fromUserId: ctx.user.id,
        });
      }),

    getUserMessages: protectedProcedure.query(async ({ ctx }) => {
      return db.getUserMessages(ctx.user.id);
    }),

    getConversation: protectedProcedure
      .input(z.object({ otherUserId: z.string() }))
      .query(async ({ ctx, input }) => {
        return db.getConversation(ctx.user.id, input.otherUserId);
      }),

    markAsRead: protectedProcedure.input(z.object({ id: z.number() })).mutation(async ({ input }) => {
      return db.markMessageAsRead(input.id);
    }),
  }),

  favorites: router({
    add: protectedProcedure
      .input(
        z.object({
          favoriteType: z.enum(["job", "service", "freelancer"]),
          jobId: z.number().optional(),
          serviceId: z.number().optional(),
          freelancerId: z.string().optional(),
        })
      )
      .mutation(async ({ ctx, input }) => {
        return db.createFavorite({
          ...input,
          userId: ctx.user.id,
        });
      }),

    getUserFavorites: protectedProcedure.query(async ({ ctx }) => {
      return db.getUserFavorites(ctx.user.id);
    }),

    remove: protectedProcedure.input(z.object({ id: z.number() })).mutation(async ({ input }) => {
      return db.removeFavorite(input.id);
    }),
  }),
});

export type AppRouter = typeof appRouter;

