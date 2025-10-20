import { useAuth } from "@/_core/hooks/useAuth";
import { Button } from "@/components/ui/button";
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from "@/components/ui/card";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from "@/components/ui/select";
import { Separator } from "@/components/ui/separator";
import { Skeleton } from "@/components/ui/skeleton";
import { Switch } from "@/components/ui/switch";
import Layout from "@/components/Layout";
import { trpc } from "@/lib/trpc";
import { Briefcase, Calendar, Clock, DollarSign, Filter, MapPin, MessageSquare, Search, X } from "lucide-react";
import { useState } from "react";
import { Link } from "wouter";

export default function Jobs() {
  const { user } = useAuth();
  const [searchQuery, setSearchQuery] = useState("");
  const [selectedCategory, setSelectedCategory] = useState<string>("all");
  const [priceRange, setPriceRange] = useState<string>("all");
  const [timeframe, setTimeframe] = useState<string>("all");
  const [urgentOnly, setUrgentOnly] = useState<boolean | undefined>(undefined);

  const { data: categories } = trpc.categories.getAll.useQuery();
  const { data: jobs, isLoading } = trpc.jobs.search.useQuery({
    query: searchQuery || "",
    categoryId: selectedCategory !== "all" ? Number(selectedCategory) : undefined,
    limit: 50,
  });

  const clearFilters = () => {
    setSearchQuery("");
    setSelectedCategory("all");
    setPriceRange("all");
    setTimeframe("all");
    setUrgentOnly(undefined);
  };

  const hasActiveFilters = searchQuery || (selectedCategory !== "all") || (priceRange !== "all") || (timeframe !== "all") || urgentOnly !== undefined;

  // Filter jobs based on additional criteria
  const filteredJobs = jobs?.filter((job: any) => {
    // Price range filter
    if (priceRange && priceRange !== "all" && job.budget) {
      const budget = job.budget / 100; // Convert cents to dollars
      const [min, max] = priceRange.split("-").map(Number);
      if (max) {
        if (budget < min || budget > max) return false;
      } else {
        // For "200+" range
        if (budget < min) return false;
      }
    }

    // Urgent only filter
    if (urgentOnly && !job.isUrgent) return false;

    return true;
  });

  const formatCurrency = (cents: number | null | undefined) => {
    if (!cents) return "Budget TBD";
    return `$${(cents / 100).toLocaleString()}`;
  };

  const formatDate = (date: Date | null | undefined) => {
    if (!date) return "Date not specified";
    return new Date(date).toLocaleDateString("en-US", {
      month: "short",
      day: "numeric",
      year: "numeric",
    });
  };

  return (
    <Layout>
      <div className="min-h-screen bg-background">
        {/* Header */}
        <div className="bg-card border-b border-border">
          <div className="container py-8">
            <h1 className="text-4xl font-bold mb-2">Requests Bulletin</h1>
            <p className="text-muted-foreground">
              Browse available job opportunities and submit your bid
            </p>
          </div>
        </div>

        <div className="container py-8">
        <div className="grid lg:grid-cols-4 gap-8">
          {/* Sidebar Filters */}
          <aside className="lg:col-span-1">
            <Card className="bg-white border-gray-200 shadow-md sticky top-20">
              <CardHeader>
                <div className="flex items-center justify-between">
                  <div className="flex items-center gap-2">
                    <Filter className="h-5 w-5 text-primary" />
                    <CardTitle className="text-lg text-gray-900">Search & Filter</CardTitle>
                  </div>
                  {hasActiveFilters && (
                    <Button
                      variant="ghost"
                      size="sm"
                      onClick={clearFilters}
                      className="h-8 px-2 text-xs"
                    >
                      Clear
                    </Button>
                  )}
                </div>
              </CardHeader>
              <CardContent className="space-y-6">
                {/* Search */}
                <div className="space-y-2">
                  <Label htmlFor="search" className="text-sm font-semibold text-gray-900">
                    Search
                  </Label>
                  <div className="relative">
                    <Search className="absolute left-3 top-1/2 -translate-y-1/2 h-4 w-4 text-gray-500" />
                    <Input
                      id="search"
                      placeholder="Search jobs..."
                      className="pl-9 bg-white text-gray-900 placeholder:text-gray-500"
                      value={searchQuery}
                      onChange={(e) => setSearchQuery(e.target.value)}
                    />
                    {searchQuery && (
                      <Button
                        variant="ghost"
                        size="icon"
                        className="absolute right-1 top-1/2 -translate-y-1/2 h-6 w-6"
                        onClick={() => setSearchQuery("")}
                      >
                        <X className="h-3 w-3" />
                      </Button>
                    )}
                  </div>
                </div>

                <Separator />

                {/* Category */}
                <div className="space-y-2">
                  <Label htmlFor="category" className="text-sm font-semibold text-gray-900">
                    Category
                  </Label>
                  <Select value={selectedCategory} onValueChange={setSelectedCategory}>
                    <SelectTrigger id="category" className="bg-white text-gray-900">
                      <SelectValue placeholder="All Categories" />
                    </SelectTrigger>
                    <SelectContent className="max-h-[300px]">
                      <SelectItem value="all">All Categories</SelectItem>
                      {categories?.map((cat: any) => (
                        <SelectItem key={cat.id} value={cat.id.toString()}>
                          {cat.icon} {cat.name}
                        </SelectItem>
                      ))}
                    </SelectContent>
                  </Select>
                </div>

                <Separator />

                {/* Budget Range */}
                <div className="space-y-2">
                  <Label htmlFor="budget" className="text-sm font-semibold text-gray-900">
                    Budget Range
                  </Label>
                  <Select value={priceRange} onValueChange={setPriceRange}>
                    <SelectTrigger id="budget" className="bg-white text-gray-900">
                      <SelectValue placeholder="Any Budget" />
                    </SelectTrigger>
                    <SelectContent>
                      <SelectItem value="all">Any Budget</SelectItem>
                      <SelectItem value="0-100">Under $100</SelectItem>
                      <SelectItem value="100-500">$100 - $500</SelectItem>
                      <SelectItem value="500-1000">$500 - $1,000</SelectItem>
                      <SelectItem value="1000-2500">$1,000 - $2,500</SelectItem>
                      <SelectItem value="2500-5000">$2,500 - $5,000</SelectItem>
                      <SelectItem value="5000-10000">$5,000 - $10,000</SelectItem>
                      <SelectItem value="10000-999999">$10,000+</SelectItem>
                    </SelectContent>
                  </Select>
                </div>

                <Separator />

                {/* Timeframe */}
                <div className="space-y-2">
                  <Label htmlFor="timeframe" className="text-sm font-semibold text-gray-900">
                    Posted Within
                  </Label>
                  <Select value={timeframe} onValueChange={setTimeframe}>
                    <SelectTrigger id="timeframe" className="bg-white text-gray-900">
                      <SelectValue placeholder="Any Time" />
                    </SelectTrigger>
                    <SelectContent>
                      <SelectItem value="all">Any Time</SelectItem>
                      <SelectItem value="today">Today</SelectItem>
                      <SelectItem value="week">This Week</SelectItem>
                      <SelectItem value="month">This Month</SelectItem>
                    </SelectContent>
                  </Select>
                </div>

                <Separator />

                {/* Urgent Only */}
                <div className="flex items-center justify-between">
                  <Label htmlFor="urgent" className="text-sm font-semibold cursor-pointer text-gray-900">
                    Urgent Only
                  </Label>
                  <Button
                    id="urgent"
                    variant={urgentOnly ? "default" : "outline"}
                    size="sm"
                    onClick={() => setUrgentOnly(urgentOnly ? undefined : true)}
                    className="h-8"
                  >
                    {urgentOnly ? "On" : "Off"}
                  </Button>
                </div>
              </CardContent>
            </Card>
          </aside>

          {/* Job Listings */}
          <main className="lg:col-span-3">
            <div className="flex items-center justify-between mb-6">
              <div className="text-sm text-gray-600">
                {hasActiveFilters && (
                  <p className="text-primary font-medium">
                    Showing filtered results
                  </p>
                )}
              </div>
              <Select defaultValue="recent">
                <SelectTrigger className="w-[180px] bg-white text-gray-900">
                  <SelectValue placeholder="Sort by" />
                </SelectTrigger>
                <SelectContent>
                  <SelectItem value="recent">Most Recent</SelectItem>
                  <SelectItem value="budget-high">Budget: High to Low</SelectItem>
                  <SelectItem value="budget-low">Budget: Low to High</SelectItem>
                  <SelectItem value="urgent">Urgent First</SelectItem>
                </SelectContent>
              </Select>
            </div>

            {isLoading ? (
              <div className="space-y-4">
                {Array.from({ length: 6 }).map((_, i) => (
                  <Card key={i} className="bg-white border-gray-200">
                    <CardHeader>
                      <Skeleton className="h-6 w-3/4" />
                      <Skeleton className="h-4 w-1/2" />
                    </CardHeader>
                    <CardContent>
                      <Skeleton className="h-20 w-full" />
                    </CardContent>
                  </Card>
                ))}
              </div>
            ) : filteredJobs && filteredJobs.length > 0 ? (
              <div className="space-y-4">
                {filteredJobs.map((job: any) => (
                  <Link key={job.id} href={`/jobs/${job.id}`}>
                    <Card className="bg-white border-gray-200 hover:border-secondary/50 transition-all shadow-md hover:shadow-lg group cursor-pointer">
                      <CardHeader>
                        <div className="flex items-start justify-between gap-4">
                          <div className="flex-1">
                            <CardTitle className="text-xl group-hover:text-secondary transition-colors text-gray-900">
                              {job.title}
                            </CardTitle>
                            <CardDescription className="mt-2 flex flex-wrap items-center gap-4 text-gray-600">
                              <span className="flex items-center gap-1">
                                <DollarSign className="h-4 w-4" />
                                {formatCurrency(job.budget)}
                              </span>
                              <span className="flex items-center gap-1">
                                <Calendar className="h-4 w-4" />
                                {formatDate(job.createdAt)}
                              </span>
                              {job.location && (
                                <span className="flex items-center gap-1">
                                  <MapPin className="h-4 w-4" />
                                  {job.location}
                                </span>
                              )}
                            </CardDescription>
                          </div>
                          {job.isUrgent && (
                            <span className="px-3 py-1 bg-red-100 text-red-700 text-xs font-semibold rounded-full">
                              URGENT
                            </span>
                          )}
                        </div>
                      </CardHeader>
                      <CardContent>
                        <p className="text-gray-700 line-clamp-3 mb-4">{job.description}</p>
                        <div className="flex items-center justify-between">
                          <div className="flex items-center gap-4 text-sm text-gray-600">
                            <span className="flex items-center gap-1">
                              <MessageSquare className="h-4 w-4" />
                              {job._count?.bids || 0} bids
                            </span>
                            {job.category && (
                              <span className="px-2 py-1 bg-gray-100 text-gray-700 rounded text-xs">
                                {job.category.icon} {job.category.name}
                              </span>
                            )}
                          </div>
                          <Button variant="outline" size="sm" className="group-hover:bg-secondary group-hover:text-white group-hover:border-secondary">
                            View Details
                          </Button>
                        </div>
                      </CardContent>
                    </Card>
                  </Link>
                ))}
              </div>
            ) : (
              <Card className="bg-white border-gray-200 shadow-md">
                <CardContent className="py-12 text-center">
                  <Briefcase className="h-12 w-12 mx-auto mb-4 text-gray-400" />
                  <h3 className="text-lg font-semibold mb-2 text-gray-900">No jobs found</h3>
                  <p className="text-gray-600 mb-4">
                    {hasActiveFilters
                      ? "Try adjusting your filters to see more results"
                      : "Be the first to post a job!"}
                  </p>
                  {hasActiveFilters && (
                    <Button onClick={clearFilters} variant="outline">
                      Clear Filters
                    </Button>
                  )}
                </CardContent>
              </Card>
            )}
          </main>
        </div>
      </div>
      </div>
    </Layout>
  );
}

