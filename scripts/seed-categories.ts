import { drizzle } from "drizzle-orm/mysql2";
import { categories } from "../drizzle/schema";

const db = drizzle(process.env.DATABASE_URL!);

const defaultCategories = [
  // Construction & Trades
  { name: "Landscaping", slug: "landscaping", description: "Garden design, lawn care, tree trimming", icon: "🌳" },
  { name: "Masonry", slug: "masonry", description: "Stonework, brickwork, concrete work", icon: "🧱" },
  { name: "Carpentry", slug: "carpentry", description: "Custom woodwork, furniture, repairs", icon: "🔨" },
  { name: "Plumbing", slug: "plumbing", description: "Pipe work, fixtures, water systems", icon: "🔧" },
  { name: "Electrical", slug: "electrical", description: "Wiring, lighting, electrical repairs", icon: "⚡" },
  { name: "Painting & Decorating", slug: "painting-decorating", description: "Interior/exterior painting, wallpaper", icon: "🎨" },
  { name: "Roofing", slug: "roofing", description: "Roof repairs, installation, maintenance", icon: "🏠" },
  { name: "HVAC", slug: "hvac", description: "Air conditioning, heating, ventilation", icon: "❄️" },
  { name: "Pool Services", slug: "pool-services", description: "Pool cleaning, maintenance, repairs", icon: "🏊" },
  
  // Home Services
  { name: "Cleaning Services", slug: "cleaning-services", description: "Home, office, deep cleaning", icon: "🧹" },
  { name: "Interior Design", slug: "interior-design", description: "Space planning, decor, styling", icon: "🛋️" },
  { name: "Home Renovation", slug: "home-renovation", description: "Remodeling, upgrades, improvements", icon: "🏗️" },
  { name: "Moving Services", slug: "moving-services", description: "Packing, transport, storage", icon: "📦" },
  { name: "Pest Control", slug: "pest-control", description: "Termite, rodent, insect control", icon: "🐜" },
  { name: "Security Systems", slug: "security-systems", description: "Alarms, cameras, access control", icon: "🔒" },
  
  // Creative & Design
  { name: "Graphic Design", slug: "graphic-design", description: "Logos, branding, print design", icon: "🎨" },
  { name: "Web Design", slug: "web-design", description: "Website design, UI/UX", icon: "💻" },
  { name: "Photography", slug: "photography", description: "Events, portraits, commercial", icon: "📸" },
  { name: "Videography", slug: "videography", description: "Video production, editing", icon: "🎥" },
  { name: "Drone Services", slug: "drone-services", description: "Aerial photography, surveying", icon: "🚁" },
  { name: "Animation", slug: "animation", description: "2D/3D animation, motion graphics", icon: "🎬" },
  { name: "Illustration", slug: "illustration", description: "Digital art, custom illustrations", icon: "🖌️" },
  
  // Digital Marketing
  { name: "Social Media Marketing", slug: "social-media-marketing", description: "Instagram, Facebook, content strategy", icon: "📱" },
  { name: "SEO Services", slug: "seo-services", description: "Search optimization, rankings", icon: "📈" },
  { name: "Content Marketing", slug: "content-marketing", description: "Blog posts, articles, copywriting", icon: "✍️" },
  { name: "Email Marketing", slug: "email-marketing", description: "Campaigns, newsletters, automation", icon: "📧" },
  { name: "PPC Advertising", slug: "ppc-advertising", description: "Google Ads, Facebook Ads", icon: "💰" },
  
  // Technology
  { name: "Web Development", slug: "web-development", description: "Website and web application development", icon: "💻" },
  { name: "Mobile App Development", slug: "mobile-app-development", description: "iOS and Android apps", icon: "📱" },
  { name: "IT Support", slug: "it-support", description: "Tech support, troubleshooting", icon: "🖥️" },
  { name: "Network Setup", slug: "network-setup", description: "WiFi, routers, network security", icon: "🌐" },
  { name: "Software Development", slug: "software-development", description: "Custom software solutions", icon: "⚙️" },
  { name: "Database Management", slug: "database-management", description: "Data management, optimization", icon: "🗄️" },
  
  // Business Services
  { name: "Accounting", slug: "accounting", description: "Bookkeeping, tax preparation", icon: "💼" },
  { name: "Legal Services", slug: "legal-services", description: "Contracts, consulting, advice", icon: "⚖️" },
  { name: "Business Consulting", slug: "business-consulting", description: "Strategy, planning, growth", icon: "📊" },
  { name: "Virtual Assistant", slug: "virtual-assistant", description: "Admin support, scheduling", icon: "📋" },
  { name: "Translation", slug: "translation", description: "Document translation, interpretation", icon: "🌍" },
  { name: "Transcription", slug: "transcription", description: "Audio to text conversion", icon: "🎙️" },
  
  // Events & Entertainment
  { name: "Event Planning", slug: "event-planning", description: "Weddings, parties, corporate events", icon: "🎉" },
  { name: "Catering", slug: "catering", description: "Food service for events", icon: "🍽️" },
  { name: "DJ Services", slug: "dj-services", description: "Music for events and parties", icon: "🎧" },
  { name: "Live Music", slug: "live-music", description: "Bands, musicians, performers", icon: "🎸" },
  { name: "Entertainment", slug: "entertainment", description: "Performers, magicians, entertainers", icon: "🎭" },
  
  // Automotive
  { name: "Auto Repair", slug: "auto-repair", description: "Mechanical repairs, maintenance", icon: "🔧" },
  { name: "Auto Detailing", slug: "auto-detailing", description: "Car cleaning, polishing, detailing", icon: "🚗" },
  { name: "Motorcycle Services", slug: "motorcycle-services", description: "Bike repairs, maintenance", icon: "🏍️" },
  
  // Personal Services
  { name: "Personal Training", slug: "personal-training", description: "Fitness coaching, workout plans", icon: "💪" },
  { name: "Tutoring", slug: "tutoring", description: "Academic tutoring, test prep", icon: "📚" },
  { name: "Life Coaching", slug: "life-coaching", description: "Personal development, coaching", icon: "🌟" },
  { name: "Beauty Services", slug: "beauty-services", description: "Hair, makeup, nails", icon: "💅" },
  { name: "Pet Services", slug: "pet-services", description: "Pet sitting, grooming, training", icon: "🐕" },
  
  // Marine Services (Bermuda-specific)
  { name: "Boat Maintenance", slug: "boat-maintenance", description: "Boat repairs, cleaning, upkeep", icon: "⛵" },
  { name: "Marine Electronics", slug: "marine-electronics", description: "Navigation, communication systems", icon: "📡" },
  { name: "Diving Services", slug: "diving-services", description: "Underwater work, inspections", icon: "🤿" },
];

async function seed() {
  console.log("Seeding categories...");
  
  for (const category of defaultCategories) {
    await db.insert(categories).values(category).onDuplicateKeyUpdate({ set: { name: category.name } });
    console.log(`✓ ${category.name}`);
  }
  
  console.log(`Done! Seeded ${defaultCategories.length} categories.`);
  process.exit(0);
}

seed().catch((error) => {
  console.error("Error seeding categories:", error);
  process.exit(1);
});

