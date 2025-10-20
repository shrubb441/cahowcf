import { Button } from "@/components/ui/button";
import { Card, CardContent, CardDescription, CardFooter, CardHeader, CardTitle } from "@/components/ui/card";
import { Input } from "@/components/ui/input";
import { Badge } from "@/components/ui/badge";
import { Skeleton } from "@/components/ui/skeleton";
import { trpc } from "@/lib/trpc";
import { ArrowRight, Briefcase, Clock, DollarSign, MapPin, Star, Users } from "lucide-react";
import { useState } from "react";
import { Link, useLocation } from "wouter";
import Layout from "@/components/Layout";

export default function Home() {
  const [searchQuery, setSearchQuery] = useState("");
  const [, navigate] = useLocation();
  
  const { data: recentJobs, isLoading: jobsLoading } = trpc.jobs.getRecent.useQuery({ limit: 6 });
  const { data: featuredFreelancers, isLoading: freelancersLoading } = trpc.users.getFeaturedFreelancers.useQuery({ limit: 6 });

  const formatCurrency = (cents: number | null | undefined) => {
    if (!cents) return "Budget TBD";
    return `$${(cents / 100).toLocaleString()}`;
  };

  const formatRating = (rating: number | null | undefined) => {
    if (!rating) return "0.0";
    return (rating / 100).toFixed(1);
  };

  return (
    <Layout>
      {/* Hero Section with Background Image */}
      <section className="hero-section relative min-h-[500px] flex items-center" style={{ backgroundImage: 'url(/bermuda-aerial.jpg)', backgroundSize: 'cover', backgroundPosition: 'center', backgroundAttachment: 'fixed' }}>
        <div className="hero-overlay" style={{ position: 'absolute', inset: 0, backgroundColor: 'rgba(7, 0, 49, 0.3)' }}></div>
        <div className="container relative z-10 py-20">
          <div className="max-w-4xl">
            <h1 className="text-5xl md:text-7xl font-bold mb-6 text-white leading-tight" style={{ textShadow: '2px 2px 8px rgba(0,0,0,0.8)' }}>
              Turn How Into <span className="text-secondary" style={{ textShadow: '2px 2px 8px rgba(0,0,0,0.6)' }}>Now</span>
            </h1>
            <p className="text-xl md:text-2xl mb-8 text-secondary font-medium" style={{ textShadow: '2px 2px 6px rgba(0,0,0,0.7)' }}>
              Bermud's best place to match jobs to experts.
            </p>
            
            {/* Search Bar */}
            <div className="flex flex-col sm:flex-row gap-3 max-w-3xl">
              <div className="flex-1 relative">
                <Input
                  type="text"
                  placeholder="Keywords"
                  className="h-14 text-lg bg-white text-gray-900 placeholder:text-gray-500 border-0 pr-16 focus:ring-2 focus:ring-secondary"
                  style={{ backgroundColor: 'white', color: '#1f2937' }}
                  value={searchQuery}
                  onChange={(e) => setSearchQuery(e.target.value)}
                  onKeyDown={(e) => { if (e.key === "Enter") navigate(`/jobs?q=${encodeURIComponent(searchQuery)}`); }}
                />
                <Button 
                  size="icon" 
                  className="absolute right-2 top-1/2 -translate-y-1/2 h-10 w-10 rounded-full bg-secondary hover:bg-secondary/90 text-primary"
                  onClick={() => navigate(`/jobs?q=${encodeURIComponent(searchQuery)}`)}
                >
                  <ArrowRight className="h-5 w-5" />
                </Button>
              </div>
            </div>
          </div>
          
          {/* Cahow Bird Mascot */}
          <div className="absolute right-32 top-1/2 -translate-y-1/2 hidden lg:block">
            <img src="/cahow-bird.png" alt="CAHOW Bird" className="h-80 w-auto opacity-95" />
          </div>
        </div>
      </section>

      {/* Main Content - Dual Panel */}
      <section className="py-16 bg-background">
        <div className="container">
          <div className="grid lg:grid-cols-2 gap-12">
            {/* Left Panel - Recent Jobs */}
            <div>
              <div className="text-center mb-8">
                <h2 className="text-3xl font-bold text-secondary mb-2 uppercase tracking-wide border-b-4 border-secondary inline-block pb-1">
                  Job Requests
                </h2>
                <p className="text-muted-foreground mt-3">Latest opportunities from clients</p>
              </div>

              <div className="space-y-4">
                {jobsLoading ? (
                  Array.from({ length: 3 }).map((_, i) => (
                    <Card key={i} className="bg-card border-border">
                      <CardHeader>
                        <Skeleton className="h-6 w-3/4" />
                        <Skeleton className="h-4 w-1/2 mt-2" />
                      </CardHeader>
                      <CardContent>
                        <Skeleton className="h-20 w-full" />
                      </CardContent>
                    </Card>
                  ))
                ) : recentJobs && recentJobs.length > 0 ? (
                  recentJobs.slice(0, 3).map((item) => (
                    <Card key={item.job.id} className="bg-white border-gray-200 hover:border-secondary/50 transition-all shadow-md">
                      <CardHeader>
                        <div className="flex items-start justify-between">
                          <div className="flex-1">
                            <CardTitle className="text-xl hover:text-secondary transition-colors">
                              <Link href={`/jobs/${item.job.id}`}>
                                {item.job.title}
                              </Link>
                            </CardTitle>
                            <CardDescription className="flex items-center gap-2 mt-2 text-gray-600">
                              <span className="uppercase text-xs">{item.user?.name || "Anonymous"}</span>
                              <span className="text-muted-foreground/50">•</span>
                              <span className="text-xs">Added on {new Date(item.job.createdAt!).toLocaleDateString()}</span>
                            </CardDescription>
                          </div>
                        </div>
                      </CardHeader>
                      <CardContent>
                        <p className="text-sm text-muted-foreground line-clamp-2 mb-4">
                          {item.job.description}
                        </p>
                        <div className="flex items-center gap-4 text-sm text-secondary">
                          {item.job.budget && (
                            <div className="flex items-center gap-1">
                              <DollarSign className="h-4 w-4" />
                              <span className="font-semibold">{formatCurrency(item.job.budget)}</span>
                            </div>
                          )}
                          {item.job.location && (
                            <div className="flex items-center gap-1 text-muted-foreground">
                              <MapPin className="h-4 w-4" />
                              <span>{item.job.location}</span>
                            </div>
                          )}
                        </div>
                      </CardContent>
                    </Card>
                  ))
                ) : (
                  <Card className="bg-white border-gray-200 shadow-md">
                    <CardContent className="py-12 text-center text-gray-600">
                      No jobs posted yet. Be the first to post a job!
                    </CardContent>
                  </Card>
                )}
              </div>
              
              <div className="mt-6 text-center">
                <Button variant="outline" size="lg" asChild className="border-secondary text-secondary hover:bg-secondary hover:text-primary">
                  <Link href="/jobs">View All Jobs</Link>
                </Button>
              </div>
            </div>

            {/* Right Panel - Featured Freelancers */}
            <div>
              <div className="text-center mb-8">
                <h2 className="text-3xl font-bold text-secondary mb-2 uppercase tracking-wide border-b-4 border-secondary inline-block pb-1">
                  Featured Experts
                </h2>
                <p className="text-muted-foreground mt-3">Top-rated professionals ready to work</p>
              </div>

              <div className="space-y-4">
                {freelancersLoading ? (
                  Array.from({ length: 3 }).map((_, i) => (
                    <Card key={i} className="bg-card border-border">
                      <CardHeader>
                        <div className="flex items-center gap-3">
                          <Skeleton className="h-16 w-16 rounded-full" />
                          <div className="flex-1">
                            <Skeleton className="h-5 w-32" />
                            <Skeleton className="h-4 w-24 mt-2" />
                          </div>
                        </div>
                      </CardHeader>
                      <CardContent>
                        <Skeleton className="h-16 w-full" />
                      </CardContent>
                    </Card>
                  ))
                ) : featuredFreelancers && featuredFreelancers.length > 0 ? (
                  featuredFreelancers.slice(0, 3).map((freelancer) => (
                    <Card key={freelancer.id} className="bg-white border-gray-200 hover:border-secondary/50 transition-all shadow-md">
                      <CardHeader>
                        <div className="flex items-start gap-4">
                          <div className="relative flex-shrink-0">
                            {freelancer.avatar ? (
                              <img
                                src={freelancer.avatar}
                                alt={freelancer.name || "Freelancer"}
                                className="h-16 w-16 rounded-full object-cover border-2 border-secondary"
                              />
                            ) : (
                              <div className="h-16 w-16 rounded-full bg-secondary/20 flex items-center justify-center border-2 border-secondary">
                                <Users className="h-8 w-8 text-secondary" />
                              </div>
                            )}
                            {freelancer.verified && (
                              <div className="absolute -bottom-1 -right-1 h-6 w-6 bg-accent rounded-full flex items-center justify-center border-2 border-background">
                                <span className="text-xs text-white">✓</span>
                              </div>
                            )}
                          </div>
                          <div className="flex-1 min-w-0">
                            <CardTitle className="text-xl hover:text-secondary transition-colors truncate">
                              <Link href={`/freelancers/${freelancer.id}`}>
                                {freelancer.name || "Freelancer"}
                              </Link>
                            </CardTitle>
                            <CardDescription className="truncate text-gray-600">
                              {freelancer.title || "Professional"}
                            </CardDescription>
                            <div className="flex items-center gap-2 mt-2">
                              <div className="flex items-center gap-1">
                                <Star className="h-4 w-4 fill-secondary text-secondary" />
                                <span className="text-sm font-medium text-secondary">{formatRating(freelancer.rating)}</span>
                                <span className="text-xs text-muted-foreground">({freelancer.reviewCount || 0})</span>
                              </div>
                            </div>
                          </div>
                        </div>
                      </CardHeader>
                      <CardContent>
                        <p className="text-sm text-muted-foreground line-clamp-2">
                          {freelancer.bio || "Experienced professional ready to help with your project."}
                        </p>
                      </CardContent>
                    </Card>
                  ))
                ) : (
                  <Card className="bg-white border-gray-200 shadow-md">
                    <CardContent className="py-12 text-center text-gray-600">
                      No featured freelancers yet. Check back soon!
                    </CardContent>
                  </Card>
                )}
              </div>
              
              <div className="mt-6 text-center">
                <Button variant="outline" size="lg" asChild className="border-secondary text-secondary hover:bg-secondary hover:text-primary">
                  <Link href="/freelancers">View All Experts</Link>
                </Button>
              </div>
            </div>
          </div>
        </div>
      </section>

      {/* CTA Section */}
      <section className="bg-card/50 py-16 border-t border-border">
        <div className="container">
          <div className="max-w-3xl mx-auto text-center">
            <h2 className="text-4xl font-bold mb-4">Ready to Get Started?</h2>
            <p className="text-lg text-muted-foreground mb-8">
              Join thousands of clients and freelancers already working together on CAHOW
            </p>
            <div className="flex flex-col sm:flex-row gap-4 justify-center">
              <Button size="lg" className="bg-secondary text-primary hover:bg-secondary/90" asChild>
                <Link href="/post-job" className="flex items-center gap-2">
                  <Briefcase className="h-5 w-5" />
                  Post a Request
                </Link>
              </Button>
              <Button size="lg" variant="outline" className="border-accent text-accent hover:bg-accent hover:text-white" asChild>
                <Link href="/freelancers" className="flex items-center gap-2">
                  <Users className="h-5 w-5" />
                  Find Experts
                </Link>
              </Button>
            </div>
          </div>
        </div>
      </section>
    </Layout>
  );
}

