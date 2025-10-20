import { useAuth } from "@/_core/hooks/useAuth";
import { Badge } from "@/components/ui/badge";
import { Button } from "@/components/ui/button";
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from "@/components/ui/card";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { Separator } from "@/components/ui/separator";
import { Skeleton } from "@/components/ui/skeleton";
import { Textarea } from "@/components/ui/textarea";
import Layout from "@/components/Layout";
import { getLoginUrl } from "@/const";
import { trpc } from "@/lib/trpc";
import { Calendar, Clock, Heart, Loader2, MapPin, Star, User } from "lucide-react";
import { useState } from "react";
import { useRoute } from "wouter";
import { toast } from "sonner";

export default function JobDetail() {
  const [, params] = useRoute("/jobs/:id");
  const jobId = params?.id ? Number(params.id) : undefined;

  const { user, isAuthenticated } = useAuth();
  const [bidAmount, setBidAmount] = useState("");
  const [bidMessage, setBidMessage] = useState("");

  const { data: jobData, isLoading } = trpc.jobs.getById.useQuery({ id: jobId! }, { enabled: !!jobId });
  const { data: bids } = trpc.bids.getJobBids.useQuery({ jobId: jobId! }, { enabled: !!jobId });

  const createBidMutation = trpc.bids.create.useMutation();
  const utils = trpc.useUtils();

  const handleSubmitBid = async (e: React.FormEvent) => {
    e.preventDefault();

    if (!isAuthenticated) {
      window.location.href = getLoginUrl();
      return;
    }

    if (!bidAmount || !bidMessage.trim()) {
      toast.error("Please fill in all fields");
      return;
    }

    try {
      const amountCents = Math.round(parseFloat(bidAmount) * 100);

      await createBidMutation.mutateAsync({
        jobId: jobId!,
        amount: amountCents,
        coverLetter: bidMessage,
      });

      toast.success("Bid submitted successfully!");
      setBidAmount("");
      setBidMessage("");
      utils.bids.getJobBids.invalidate({ jobId: jobId! });
      utils.jobs.getById.invalidate({ id: jobId! });
    } catch (error) {
      toast.error("Failed to submit bid. Please try again.");
      console.error(error);
    }
  };

  const formatCurrency = (cents: number | null | undefined) => {
    if (!cents) return "Budget TBD";
    return `$${(cents / 100).toLocaleString()}`;
  };

  const formatRating = (rating: number | null | undefined) => {
    if (!rating) return "0.0";
    return (rating / 100).toFixed(1);
  };

  if (isLoading) {
    return (
      <Layout>
        <div className="container py-8">
          <div className="grid lg:grid-cols-3 gap-8">
            <div className="lg:col-span-2 space-y-6">
              <Card className="bg-card border-border">
                <CardHeader>
                  <Skeleton className="h-8 w-3/4" />
                  <Skeleton className="h-4 w-1/2" />
                </CardHeader>
                <CardContent>
                  <Skeleton className="h-40 w-full" />
                </CardContent>
              </Card>
            </div>
            <div>
              <Card className="bg-card border-border">
                <CardContent className="pt-6">
                  <Skeleton className="h-32 w-full" />
                </CardContent>
              </Card>
            </div>
          </div>
        </div>
      </Layout>
    );
  }

  if (!jobData) {
    return (
      <Layout>
        <div className="container py-16">
          <Card className="max-w-md mx-auto bg-card border-border">
            <CardHeader>
              <CardTitle className="text-foreground">Job Not Found</CardTitle>
              <CardDescription>The job you're looking for doesn't exist</CardDescription>
            </CardHeader>
          </Card>
        </div>
      </Layout>
    );
  }

  const { job, user: jobOwner } = jobData;
  const isOwner = user?.id === job.userId;

  return (
    <Layout>
      {/* Page Header */}
      <div className="bg-primary py-12 border-b border-border">
        <div className="container">
          <div className="flex items-start justify-between mb-4">
            <div className="flex-1">
              <h1 className="text-4xl font-bold mb-2 text-foreground">{job.title}</h1>
              <div className="flex items-center gap-4 text-muted-foreground">
                <span className="uppercase text-sm font-medium">{jobOwner?.name || "Anonymous"}</span>
                <span>•</span>
                <span className="text-sm flex items-center gap-1">
                  <Calendar className="h-4 w-4" />
                  Added on {new Date(job.createdAt!).toLocaleDateString("en-US", { month: "short", day: "numeric", year: "numeric" })}
                </span>
              </div>
            </div>
            <div className="flex items-center gap-2">
              <Button size="icon" variant="ghost" className="text-foreground hover:text-secondary">
                <Heart className="h-5 w-5" />
              </Button>
              {job.status === "open" && (
                <Badge variant="default" className="bg-secondary text-primary">
                  {job.status}
                </Badge>
              )}
            </div>
          </div>
        </div>
      </div>

      <div className="container py-8">
        <div className="grid lg:grid-cols-3 gap-8">
          {/* Main Content */}
          <div className="lg:col-span-2 space-y-6">
            {/* Job Description */}
            <Card className="bg-card border-border">
              <CardHeader>
                <CardTitle className="text-foreground">Details</CardTitle>
              </CardHeader>
              <CardContent>
                <p className="text-muted-foreground whitespace-pre-wrap">{job.description}</p>

                <Separator className="my-6 bg-border" />

                <div className="grid grid-cols-2 gap-4 text-sm">
                  {job.categoryId && (
                    <div>
                      <div className="text-muted-foreground mb-1">Category</div>
                      <div className="font-medium text-foreground">
                        Category #{job.categoryId}
                      </div>
                    </div>
                  )}
                  {job.experienceLevel && (
                    <div>
                      <div className="text-muted-foreground mb-1">Experience Level</div>
                      <div className="font-medium text-foreground capitalize">{job.experienceLevel}</div>
                    </div>
                  )}
                  {job.duration && (
                    <div>
                      <div className="text-muted-foreground mb-1">Duration</div>
                      <div className="font-medium text-foreground flex items-center gap-1">
                        <Clock className="h-4 w-4" />
                        {job.duration}
                      </div>
                    </div>
                  )}
                  {job.location && (
                    <div>
                      <div className="text-muted-foreground mb-1">Location</div>
                      <div className="font-medium text-foreground flex items-center gap-1">
                        <MapPin className="h-4 w-4" />
                        {job.location}
                        {job.remote && <Badge variant="secondary" className="ml-1 text-xs">Remote</Badge>}
                      </div>
                    </div>
                  )}
                </div>
              </CardContent>
            </Card>

            {/* Bids Section */}
            {bids && bids.length > 0 && (
              <Card className="bg-card border-border">
                <CardHeader>
                  <CardTitle className="text-foreground">Bids ({bids.length})</CardTitle>
                </CardHeader>
                <CardContent className="space-y-4">
                  {bids.map((bidData: any) => (
                    <div key={bidData.bid.id} className="p-4 border border-border rounded-lg bg-background">
                      <div className="flex items-start justify-between mb-3">
                        <div className="flex items-center gap-3">
                          {bidData.user?.avatar ? (
                            <img
                              src={bidData.user.avatar}
                              alt={bidData.user.name || "User"}
                              className="h-10 w-10 rounded-full object-cover"
                            />
                          ) : (
                            <div className="h-10 w-10 rounded-full bg-secondary/20 flex items-center justify-center">
                              <User className="h-5 w-5 text-secondary" />
                            </div>
                          )}
                          <div>
                            <div className="font-medium text-foreground">{bidData.user?.name || "Anonymous"}</div>
                            {bidData.user?.rating && (
                              <div className="flex items-center gap-1 text-xs text-muted-foreground">
                                <Star className="h-3 w-3 fill-secondary text-secondary" />
                                {formatRating(bidData.user.rating)} ({bidData.user.reviewCount || 0})
                              </div>
                            )}
                          </div>
                        </div>
                        <div className="text-right">
                          <div className="font-semibold text-secondary">{formatCurrency(bidData.bid.amount)}</div>
                          <div className="text-xs text-muted-foreground">
                            {new Date(bidData.bid.createdAt!).toLocaleDateString()}
                          </div>
                        </div>
                      </div>
                      <p className="text-sm text-muted-foreground">{bidData.bid.message}</p>
                    </div>
                  ))}
                </CardContent>
              </Card>
            )}
          </div>

          {/* Sidebar */}
          <div className="space-y-6">
            {/* Budget Card */}
            <Card className="bg-card border-border">
              <CardContent className="pt-6">
                <div className="text-center mb-6">
                  <div className="text-3xl font-bold text-secondary mb-1">{formatCurrency(job.budget)}</div>
                  {job.budgetType && (
                    <div className="text-sm text-muted-foreground capitalize">
                      {job.budgetType === "hourly" ? "/hr" : "Fixed Price"}
                    </div>
                  )}
                </div>

                {!isOwner && job.status === "open" && (
                  <>
                    <Button className="w-full mb-3 bg-secondary text-primary hover:bg-secondary/90" onClick={() => document.getElementById("bid-form")?.scrollIntoView({ behavior: "smooth" })}>
                      Reply to Listing
                    </Button>
                    <Button variant="outline" className="w-full border-accent text-accent hover:bg-accent hover:text-white">
                      <Star className="h-4 w-4 mr-2" />
                      Write a Review
                    </Button>
                    <Button variant="ghost" className="w-full mt-2 text-muted-foreground hover:text-foreground">
                      Report Listing
                    </Button>
                  </>
                )}
              </CardContent>
            </Card>

            {/* Owner Card */}
            {jobOwner && (
              <Card className="bg-card border-border">
                <CardHeader>
                  <div className="flex items-center gap-3">
                    {jobOwner.avatar ? (
                      <img src={jobOwner.avatar} alt={jobOwner.name || "User"} className="h-16 w-16 rounded-full object-cover" />
                    ) : (
                      <div className="h-16 w-16 rounded-full bg-secondary/20 flex items-center justify-center">
                        <User className="h-8 w-8 text-secondary" />
                      </div>
                    )}
                    <div className="flex-1">
                      <CardTitle className="text-lg text-foreground">{jobOwner.name || "Anonymous"}</CardTitle>
                      {jobOwner.rating && (
                        <div className="flex items-center gap-1 text-sm text-muted-foreground mt-1">
                          <Star className="h-4 w-4 fill-secondary text-secondary" />
                          {formatRating(jobOwner.rating)} ({jobOwner.reviewCount || 0})
                        </div>
                      )}
                      {jobOwner.verified && (
                        <Badge variant="secondary" className="mt-2 text-xs bg-accent text-white">
                          ✓ Verified
                        </Badge>
                      )}
                    </div>
                  </div>
                </CardHeader>
                <CardContent>
                  <div className="text-sm text-muted-foreground mb-4">
                    Member since {new Date(jobOwner.createdAt!).toLocaleDateString("en-US", { month: "long", year: "numeric" })}
                  </div>
                  {jobOwner.location && (
                    <div className="flex items-center gap-2 text-sm text-muted-foreground">
                      <MapPin className="h-4 w-4" />
                      {jobOwner.location}
                    </div>
                  )}
                </CardContent>
              </Card>
            )}

            {/* Submit Bid Form */}
            {!isOwner && job.status === "open" && (
              <Card id="bid-form" className="bg-card border-border">
                <CardHeader>
                  <CardTitle className="text-foreground">Submit a Bid</CardTitle>
                  <CardDescription>Propose your offer for this job</CardDescription>
                </CardHeader>
                <CardContent>
                  {isAuthenticated ? (
                    <form onSubmit={handleSubmitBid} className="space-y-4">
                      <div className="space-y-2">
                        <Label htmlFor="bidAmount" className="text-foreground">Your Bid ($)</Label>
                        <Input
                          id="bidAmount"
                          type="number"
                          step="0.01"
                          placeholder="0.00"
                          value={bidAmount}
                          onChange={(e) => setBidAmount(e.target.value)}
                          required
                          className="bg-background border-border text-foreground"
                        />
                      </div>
                      <div className="space-y-2">
                        <Label htmlFor="bidMessage" className="text-foreground">Message</Label>
                        <Textarea
                          id="bidMessage"
                          placeholder="Explain why you're the best fit..."
                          rows={4}
                          value={bidMessage}
                          onChange={(e) => setBidMessage(e.target.value)}
                          required
                          className="bg-background border-border text-foreground"
                        />
                      </div>
                      <Button type="submit" disabled={createBidMutation.isPending} className="w-full bg-secondary text-primary hover:bg-secondary/90">
                        {createBidMutation.isPending ? (
                          <>
                            <Loader2 className="mr-2 h-4 w-4 animate-spin" />
                            Submitting...
                          </>
                        ) : (
                          "Submit Bid"
                        )}
                      </Button>
                    </form>
                  ) : (
                    <div className="text-center py-4">
                      <p className="text-sm text-muted-foreground mb-4">Sign in to submit a bid</p>
                      <Button asChild className="w-full bg-secondary text-primary hover:bg-secondary/90">
                        <a href={getLoginUrl()}>Sign In</a>
                      </Button>
                    </div>
                  )}
                </CardContent>
              </Card>
            )}
          </div>
        </div>
      </div>
    </Layout>
  );
}

