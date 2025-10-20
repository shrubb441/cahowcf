import { drizzle } from "drizzle-orm/mysql2";
import { users, jobs, services, categories } from "../drizzle/schema";

const db = drizzle(process.env.DATABASE_URL!);

async function seedTestData() {
  console.log("🌱 Seeding test data...");

  try {
    // Get some categories
    const allCategories = await db.select().from(categories).limit(10);
    
    if (allCategories.length === 0) {
      console.error("❌ No categories found. Please run seed-categories.ts first.");
      process.exit(1);
    }

    // Create test users
    console.log("Creating test users...");
    
    // Test Client
    await db.insert(users).values({
      id: "test-client-001",
      name: "John Smith",
      email: "john.smith@example.com",
      bio: "Local business owner looking for talented professionals to help grow my business.",
      accountType: "client",
      role: "user",
      createdAt: new Date(),
      lastSignedIn: new Date(),
    }).onDuplicateKeyUpdate({ set: { lastSignedIn: new Date() } });

    // Test Freelancer 1 - Web Developer
    await db.insert(users).values({
      id: "test-freelancer-001",
      name: "Sarah Johnson",
      email: "sarah.johnson@example.com",
      bio: "Full-stack web developer with 5+ years of experience. Specializing in React, Node.js, and modern web technologies. Based in Bermuda and available for local projects.",
      accountType: "freelancer",
      role: "user",
      location: "Hamilton, Bermuda",
      website: "https://sarahjohnson.dev",
      hourlyRate: 7500, // $75/hr in cents
      rating: 4.8,
      reviewCount: 24,
      isVerified: true,
      createdAt: new Date(Date.now() - 180 * 24 * 60 * 60 * 1000), // 180 days ago
      lastSignedIn: new Date(),
    }).onDuplicateKeyUpdate({ set: { lastSignedIn: new Date() } });

    // Test Freelancer 2 - Graphic Designer
    await db.insert(users).values({
      id: "test-freelancer-002",
      name: "Marcus Williams",
      email: "marcus.williams@example.com",
      bio: "Creative graphic designer and brand specialist. I help businesses stand out with stunning visual identities, logos, and marketing materials.",
      accountType: "freelancer",
      role: "user",
      location: "St. George's, Bermuda",
      hourlyRate: 6000, // $60/hr in cents
      rating: 4.9,
      reviewCount: 31,
      isVerified: true,
      createdAt: new Date(Date.now() - 365 * 24 * 60 * 60 * 1000), // 1 year ago
      lastSignedIn: new Date(),
    }).onDuplicateKeyUpdate({ set: { lastSignedIn: new Date() } });

    // Test Freelancer 3 - Landscaper
    await db.insert(users).values({
      id: "test-freelancer-003",
      name: "David Brown",
      email: "david.brown@example.com",
      bio: "Professional landscaper with 10+ years experience. Specializing in garden design, maintenance, and tropical landscaping for Bermuda homes.",
      accountType: "freelancer",
      role: "user",
      location: "Southampton, Bermuda",
      hourlyRate: 5000, // $50/hr in cents
      rating: 4.7,
      reviewCount: 18,
      isVerified: false,
      createdAt: new Date(Date.now() - 90 * 24 * 60 * 60 * 1000), // 90 days ago
      lastSignedIn: new Date(),
    }).onDuplicateKeyUpdate({ set: { lastSignedIn: new Date() } });

    console.log("✅ Test users created");

    // Create test job posts
    console.log("Creating test job posts...");

    const webDevCategory = allCategories.find(c => c.name.toLowerCase().includes("web") || c.name.toLowerCase().includes("developer"));
    const graphicCategory = allCategories.find(c => c.name.toLowerCase().includes("graphic") || c.name.toLowerCase().includes("design"));
    const landscapeCategory = allCategories.find(c => c.name.toLowerCase().includes("landscape") || c.name.toLowerCase().includes("garden"));

    await db.insert(jobs).values({
      userId: "test-client-001",
      title: "Website Redesign for Local Restaurant",
      description: "Looking for an experienced web developer to redesign our restaurant website. We need a modern, mobile-friendly site with online ordering capabilities. Must include menu display, photo gallery, and reservation system. Timeline: 4-6 weeks.",
      categoryId: webDevCategory?.id || allCategories[0].id,
      budget: 350000, // $3,500
      location: "Hamilton, Bermuda",
      status: "open",
      isUrgent: false,
      createdAt: new Date(Date.now() - 2 * 24 * 60 * 60 * 1000), // 2 days ago
    });

    await db.insert(jobs).values({
      userId: "test-client-001",
      title: "Logo Design for New Business",
      description: "Starting a new coffee shop and need a professional logo design. Looking for something modern, clean, and memorable. Should work well on signage, cups, and digital media. Need multiple concepts to choose from.",
      categoryId: graphicCategory?.id || allCategories[1].id,
      budget: 80000, // $800
      location: "St. George's, Bermuda",
      status: "open",
      isUrgent: true,
      createdAt: new Date(Date.now() - 1 * 24 * 60 * 60 * 1000), // 1 day ago
    });

    await db.insert(jobs).values({
      userId: "test-client-001",
      title: "Garden Landscaping and Maintenance",
      description: "Need professional landscaper for complete garden redesign at residential property. Includes removing old plants, installing new tropical plants, creating stone pathways, and setting up irrigation system. Ongoing monthly maintenance also required.",
      categoryId: landscapeCategory?.id || allCategories[2].id,
      budget: 500000, // $5,000
      location: "Southampton, Bermuda",
      status: "open",
      isUrgent: false,
      createdAt: new Date(Date.now() - 5 * 24 * 60 * 60 * 1000), // 5 days ago
    });

    await db.insert(jobs).values({
      userId: "test-client-001",
      title: "Social Media Marketing Campaign",
      description: "Looking for a social media expert to create and manage a 3-month marketing campaign for our retail store. Need content creation, posting schedule, engagement management, and monthly analytics reports.",
      categoryId: allCategories.find(c => c.name.toLowerCase().includes("social") || c.name.toLowerCase().includes("marketing"))?.id || allCategories[3].id,
      budget: 250000, // $2,500
      location: "Hamilton, Bermuda",
      status: "open",
      isUrgent: false,
      createdAt: new Date(Date.now() - 7 * 24 * 60 * 60 * 1000), // 7 days ago
    });

    console.log("✅ Test job posts created");

    // Create test services
    console.log("Creating test services...");

    await db.insert(services).values({
      userId: "test-freelancer-001",
      title: "Custom Website Development",
      description: "I build modern, responsive websites using the latest technologies. From simple landing pages to complex web applications, I deliver high-quality solutions tailored to your needs. Includes: React/Next.js development, responsive design, SEO optimization, and ongoing support.",
      categoryId: webDevCategory?.id || allCategories[0].id,
      price: 300000, // $3,000 starting
      deliveryTime: 30, // 30 days
      isActive: true,
      createdAt: new Date(Date.now() - 60 * 24 * 60 * 60 * 1000), // 60 days ago
    });

    await db.insert(services).values({
      userId: "test-freelancer-001",
      title: "Website Maintenance & Support",
      description: "Keep your website running smoothly with my monthly maintenance service. Includes updates, security patches, bug fixes, content updates, and technical support. Perfect for businesses that need reliable ongoing support.",
      categoryId: webDevCategory?.id || allCategories[0].id,
      price: 50000, // $500/month
      deliveryTime: 1, // Monthly service
      isActive: true,
      createdAt: new Date(Date.now() - 45 * 24 * 60 * 60 * 1000), // 45 days ago
    });

    await db.insert(services).values({
      userId: "test-freelancer-002",
      title: "Professional Logo Design",
      description: "Stand out with a unique, professional logo. I provide 3 initial concepts, unlimited revisions, and deliver final files in all formats (PNG, SVG, PDF). Includes brand guidelines and social media kit. Fast turnaround!",
      categoryId: graphicCategory?.id || allCategories[1].id,
      price: 75000, // $750
      deliveryTime: 7, // 7 days
      isActive: true,
      createdAt: new Date(Date.now() - 90 * 24 * 60 * 60 * 1000), // 90 days ago
    });

    await db.insert(services).values({
      userId: "test-freelancer-002",
      title: "Complete Brand Identity Package",
      description: "Full branding solution for your business. Includes logo design, color palette, typography selection, business cards, letterhead, and brand guidelines. Everything you need to launch your brand professionally.",
      categoryId: graphicCategory?.id || allCategories[1].id,
      price: 200000, // $2,000
      deliveryTime: 14, // 14 days
      isActive: true,
      createdAt: new Date(Date.now() - 75 * 24 * 60 * 60 * 1000), // 75 days ago
    });

    await db.insert(services).values({
      userId: "test-freelancer-003",
      title: "Residential Garden Design & Installation",
      description: "Transform your outdoor space with professional landscaping. I specialize in tropical gardens perfect for Bermuda's climate. Service includes design consultation, plant selection, installation, and initial care instructions.",
      categoryId: landscapeCategory?.id || allCategories[2].id,
      price: 400000, // $4,000
      deliveryTime: 21, // 21 days
      isActive: true,
      createdAt: new Date(Date.now() - 30 * 24 * 60 * 60 * 1000), // 30 days ago
    });

    await db.insert(services).values({
      userId: "test-freelancer-003",
      title: "Monthly Garden Maintenance",
      description: "Keep your garden looking beautiful year-round. Monthly service includes lawn mowing, hedge trimming, weeding, fertilizing, and seasonal plant care. Reliable and professional service.",
      categoryId: landscapeCategory?.id || allCategories[2].id,
      price: 25000, // $250/month
      deliveryTime: 1, // Monthly
      isActive: true,
      createdAt: new Date(Date.now() - 20 * 24 * 60 * 60 * 1000), // 20 days ago
    });

    console.log("✅ Test services created");

    console.log("\n🎉 Test data seeding complete!");
    console.log("\nTest Accounts Created:");
    console.log("━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━");
    console.log("Client Account:");
    console.log("  Name: John Smith");
    console.log("  ID: test-client-001");
    console.log("  Jobs Posted: 4");
    console.log("\nFreelancer Accounts:");
    console.log("  1. Sarah Johnson (Web Developer)");
    console.log("     ID: test-freelancer-001");
    console.log("     Services: 2");
    console.log("     Rating: 4.8 ⭐");
    console.log("\n  2. Marcus Williams (Graphic Designer)");
    console.log("     ID: test-freelancer-002");
    console.log("     Services: 2");
    console.log("     Rating: 4.9 ⭐");
    console.log("\n  3. David Brown (Landscaper)");
    console.log("     ID: test-freelancer-003");
    console.log("     Services: 2");
    console.log("     Rating: 4.7 ⭐");
    console.log("━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━");

  } catch (error) {
    console.error("❌ Error seeding test data:", error);
    throw error;
  }
}

seedTestData()
  .then(() => {
    console.log("\n✅ Done!");
    process.exit(0);
  })
  .catch((error) => {
    console.error("Failed to seed test data:", error);
    process.exit(1);
  });

