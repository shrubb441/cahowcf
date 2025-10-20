import { useAuth } from "@/_core/hooks/useAuth";
import Layout from "@/components/Layout";
import { Button } from "@/components/ui/button";
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from "@/components/ui/card";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from "@/components/ui/select";
import { Separator } from "@/components/ui/separator";
import { Skeleton } from "@/components/ui/skeleton";
import { trpc } from "@/lib/trpc";
import { Heart, MapPin, Search, Star, Users, X } from "lucide-react";
import { useState } from "react";
import { Link } from "wouter";

export default function Freelancers() {
  const { user } = useAuth();
  const [searchQuery, setSearchQuery] = useState("");
  const [selectedCategory, setSelectedCategory] = useState<string>("all");
  const [priceRange, setPriceRange] = useState<string>("all");
  const [availability, setAvailability] = useState<string>("all");
  const [rating, setRating] = useState<string>("all");
  const [verified, setVerified] = useState<boolean | undefined>(undefined);

  const { data: categories } = trpc.categories.getAll.useQuery();
  const { data: freelancers, isLoading } = trpc.users.searchFreelancers.useQuery({
    query: searchQuery || "",
    limit: 50,
  });

  const clearFilters = () => {
    setSearchQuery("");
    setSelectedCategory("all");
    setPriceRange("all");
    setAvailability("all");
    setRating("all");
    setVerified(undefined);
  };

  const hasActiveFilters = searchQuery || (selectedCategory !== "all") || (priceRange !== "all") || (availability !== "all") || (rating !== "all") || verified !== undefined;

  // Filter freelancers based on additional criteria
  const filteredFreelancers = freelancers?.filter((freelancer: any) => {
    // Rating filter
    if (rating && rating !== "all" && freelancer.rating) {
      const minRating = parseFloat(rating);
      if (freelancer.rating < minRating) return false;
    }
    
    // Verified filter
    if (verified !== undefined && freelancer.verified !== verified) {
      return false;
    }
    
    return true;
  });

  return (
    <Layout>
      <div className="min-h-screen bg-background">
        {/* Header */}
        <div className="bg-card border-b border-border">
          <div className="container py-8">
            <h1 className="text-4xl font-bold mb-2">Find An Expert</h1>
            <p className="text-muted-foreground">
              Browse talented professionals ready to help with your project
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
                    <CardTitle className="text-lg">Filters</CardTitle>
                    {hasActiveFilters && (
                      <Button
                        variant="ghost"
                        size="sm"
                        onClick={clearFilters}
                        className="text-xs text-muted-foreground hover:text-foreground"
                      >
                        Clear All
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
                        placeholder="Search experts..."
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

                  {/* Price Range */}
                  <div className="space-y-2">
                    <Label htmlFor="price" className="text-sm font-semibold text-gray-900">
                      Price Range
                    </Label>
                    <Select value={priceRange} onValueChange={setPriceRange}>
                      <SelectTrigger id="price" className="bg-white text-gray-900">
                        <SelectValue placeholder="Any Budget" />
                      </SelectTrigger>
                      <SelectContent>
                        <SelectItem value="all">Any Budget</SelectItem>
                        <SelectItem value="0-50">$0 - $50/hr</SelectItem>
                        <SelectItem value="50-100">$50 - $100/hr</SelectItem>
                        <SelectItem value="100-200">$100 - $200/hr</SelectItem>
                        <SelectItem value="200+">$200+/hr</SelectItem>
                      </SelectContent>
                    </Select>
                  </div>

                  <Separator />

                  {/* Availability */}
                  <div className="space-y-2">
                    <Label htmlFor="availability" className="text-sm font-semibold text-gray-900">
                      Availability
                    </Label>
                    <Select value={availability} onValueChange={setAvailability}>
                      <SelectTrigger id="availability" className="bg-white text-gray-900">
                        <SelectValue placeholder="Any Time" />
                      </SelectTrigger>
                      <SelectContent>
                        <SelectItem value="all">Any Time</SelectItem>
                        <SelectItem value="immediate">Available Now</SelectItem>
                        <SelectItem value="week">Within a Week</SelectItem>
                        <SelectItem value="month">Within a Month</SelectItem>
                      </SelectContent>
                    </Select>
                  </div>

                  <Separator />

                  {/* Rating */}
                  <div className="space-y-2">
                    <Label htmlFor="rating" className="text-sm font-semibold text-gray-900">
                      Minimum Rating
                    </Label>
                    <Select value={rating} onValueChange={setRating}>
                      <SelectTrigger id="rating" className="bg-white text-gray-900">
                        <SelectValue placeholder="Any Rating" />
                      </SelectTrigger>
                      <SelectContent>
                        <SelectItem value="all">Any Rating</SelectItem>
                        <SelectItem value="4.5">⭐ 4.5+</SelectItem>
                        <SelectItem value="4.0">⭐ 4.0+</SelectItem>
                        <SelectItem value="3.5">⭐ 3.5+</SelectItem>
                        <SelectItem value="3.0">⭐ 3.0+</SelectItem>
                      </SelectContent>
                    </Select>
                  </div>

                  <Separator />

                  {/* Verified Only */}
                  <div className="flex items-center justify-between">
                    <Label htmlFor="verified" className="text-sm font-semibold cursor-pointer text-gray-900">
                      Verified Only
                    </Label>
                    <Button
                      id="verified"
                      variant={verified ? "default" : "outline"}
                      size="sm"
                      onClick={() => setVerified(verified ? undefined : true)}
                      className={verified ? "bg-accent text-white" : ""}
                    >
                      {verified ? "✓ On" : "Off"}
                    </Button>
                  </div>
                </CardContent>
              </Card>
            </aside>

            {/* Main Content */}
            <div className="lg:col-span-3">
              {/* Results Header */}
              <div className="flex items-center justify-between mb-6">
                <div>
                  <h2 className="text-2xl font-bold">
                    {isLoading ? "Loading..." : `${filteredFreelancers?.length || 0} Experts Found`}
                  </h2>
                  {hasActiveFilters && (
                    <p className="text-sm text-muted-foreground mt-1">
                      Showing filtered results
                    </p>
                  )}
                </div>
                <Select defaultValue="relevant">
                  <SelectTrigger className="w-[180px] bg-white text-gray-900">
                    <SelectValue placeholder="Sort by" />
                  </SelectTrigger>
                  <SelectContent>
                    <SelectItem value="relevant">Most Relevant</SelectItem>
                    <SelectItem value="rating">Highest Rated</SelectItem>
                    <SelectItem value="reviews">Most Reviews</SelectItem>
                    <SelectItem value="recent">Recently Active</SelectItem>
                  </SelectContent>
                </Select>
              </div>

              {/* Freelancers Grid */}
              <div className="grid md:grid-cols-2 gap-6">
                {isLoading ? (
                  Array.from({ length: 6 }).map((_, i) => (
                    <Card key={i} className="bg-white border-gray-200">
                      <CardHeader>
                        <div className="flex items-start gap-4">
                          <Skeleton className="h-20 w-20 rounded-full" />
                          <div className="flex-1 space-y-2">
                            <Skeleton className="h-5 w-32" />
                            <Skeleton className="h-4 w-24" />
                            <Skeleton className="h-4 w-full" />
                          </div>
                        </div>
                      </CardHeader>
                    </Card>
                  ))
                ) : filteredFreelancers && filteredFreelancers.length > 0 ? (
                  filteredFreelancers.map((freelancer: any) => (
                    <Card
                      key={freelancer.id}
                      className="bg-white border-gray-200 hover:border-secondary/50 transition-all shadow-md hover:shadow-lg group"
                    >
                      <CardHeader>
                        <div className="flex items-start gap-4">
                          <div className="relative flex-shrink-0">
                            {freelancer.avatar ? (
                              <img
                                src={freelancer.avatar}
                                alt={freelancer.name || "Freelancer"}
                                className="h-20 w-20 rounded-full object-cover border-2 border-secondary"
                              />
                            ) : (
                              <div className="h-20 w-20 rounded-full bg-secondary/20 flex items-center justify-center border-2 border-secondary">
                                <Users className="h-10 w-10 text-secondary" />
                              </div>
                            )}
                            {freelancer.verified && (
                              <div className="absolute -bottom-1 -right-1 h-7 w-7 bg-accent rounded-full flex items-center justify-center border-2 border-white">
                                <span className="text-xs text-white font-bold">✓</span>
                              </div>
                            )}
                          </div>
                          <div className="flex-1 min-w-0">
                            <div className="flex items-start justify-between gap-2">
                              <div className="flex-1 min-w-0">
                                <CardTitle className="text-xl group-hover:text-secondary transition-colors truncate">
                                  <Link href={`/freelancers/${freelancer.id}`}>
                                    {freelancer.name || "Freelancer"}
                                  </Link>
                                </CardTitle>
                                <CardDescription className="truncate text-gray-600 font-medium">
                                  {freelancer.title || "Professional"}
                                </CardDescription>
                              </div>
                              <Button
                                variant="ghost"
                                size="icon"
                                className="flex-shrink-0 text-muted-foreground hover:text-red-500"
                              >
                                <Heart className="h-5 w-5" />
                              </Button>
                            </div>
                            <div className="flex items-center gap-3 mt-2 text-sm">
                              {freelancer.rating && (
                                <div className="flex items-center gap-1">
                                  <Star className="h-4 w-4 fill-yellow-400 text-yellow-400" />
                                  <span className="font-semibold">{freelancer.rating.toFixed(1)}</span>
                                  <span className="text-muted-foreground">
                                    ({freelancer.reviewCount || 0})
                                  </span>
                                </div>
                              )}
                              {freelancer.location && (
                                <div className="flex items-center gap-1 text-muted-foreground">
                                  <MapPin className="h-4 w-4" />
                                  <span>{freelancer.location}</span>
                                </div>
                              )}
                            </div>
                          </div>
                        </div>
                      </CardHeader>
                      <CardContent>
                        <p className="text-sm text-gray-700 line-clamp-2 mb-4">
                          {freelancer.bio || "No bio available"}
                        </p>
                        <div className="flex items-center justify-between">
                          <div className="text-sm text-muted-foreground">
                            <span className="font-semibold text-foreground">
                              {freelancer.completedJobs || 0}
                            </span>{" "}
                            jobs completed
                          </div>
                          <Button size="sm" className="bg-secondary text-primary hover:bg-secondary/90" asChild>
                            <Link href={`/freelancers/${freelancer.id}`}>View Profile</Link>
                          </Button>
                        </div>
                      </CardContent>
                    </Card>
                  ))
                ) : (
                  <Card className="md:col-span-2 bg-white border-gray-200 shadow-md">
                    <CardContent className="py-12 text-center">
                      <Users className="h-16 w-16 text-muted-foreground mx-auto mb-4" />
                      <h3 className="text-xl font-semibold mb-2">No experts found</h3>
                      <p className="text-muted-foreground mb-4">
                        Try adjusting your filters or search terms
                      </p>
                      {hasActiveFilters && (
                        <Button onClick={clearFilters} variant="outline">
                          Clear Filters
                        </Button>
                      )}
                    </CardContent>
                  </Card>
                )}
              </div>
            </div>
          </div>
        </div>
      </div>
    </Layout>
  );
}

