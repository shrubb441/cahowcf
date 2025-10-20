import { useAuth } from "@/_core/hooks/useAuth";
import { Button } from "@/components/ui/button";
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from "@/components/ui/card";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from "@/components/ui/select";
import { Textarea } from "@/components/ui/textarea";
import { Switch } from "@/components/ui/switch";
import Layout from "@/components/Layout";
import { getLoginUrl } from "@/const";
import { trpc } from "@/lib/trpc";
import { Loader2 } from "lucide-react";
import { useState } from "react";
import { useLocation } from "wouter";
import { toast } from "sonner";

export default function PostJob() {
  const { isAuthenticated } = useAuth();
  const [, navigate] = useLocation();
  const [title, setTitle] = useState("");
  const [description, setDescription] = useState("");
  const [categoryId, setCategoryId] = useState<number | undefined>();
  const [budget, setBudget] = useState("");
  const [budgetType, setBudgetType] = useState<"fixed" | "hourly">("fixed");
  const [duration, setDuration] = useState("");
  const [experienceLevel, setExperienceLevel] = useState<"entry" | "intermediate" | "expert">("intermediate");
  const [location, setLocation] = useState("");
  const [remote, setRemote] = useState(true);

  const { data: categories } = trpc.categories.getAll.useQuery();
  const createJobMutation = trpc.jobs.create.useMutation();
  const utils = trpc.useUtils();

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault();

    if (!title.trim() || !description.trim()) {
      toast.error("Please fill in all required fields");
      return;
    }

    try {
      const budgetCents = budget ? Math.round(parseFloat(budget) * 100) : undefined;

      const jobId = await createJobMutation.mutateAsync({
        title,
        description,
        categoryId,
        budget: budgetCents,
        budgetType,
        duration: duration || undefined,
        experienceLevel,
        location: location || undefined,
        remote,
      });

      toast.success("Job posted successfully!");
      utils.jobs.getRecent.invalidate();
      navigate(`/jobs/${jobId}`);
    } catch (error) {
      toast.error("Failed to post job. Please try again.");
      console.error(error);
    }
  };

  if (!isAuthenticated) {
    return (
      <Layout>
        <div className="container py-16">
          <Card className="max-w-md mx-auto bg-card border-border">
            <CardHeader>
              <CardTitle className="text-foreground">Sign In Required</CardTitle>
              <CardDescription>You need to be signed in to post a job</CardDescription>
            </CardHeader>
            <CardContent>
              <Button asChild className="w-full bg-secondary text-primary hover:bg-secondary/90">
                <a href={getLoginUrl()}>Sign In</a>
              </Button>
            </CardContent>
          </Card>
        </div>
      </Layout>
    );
  }

  return (
    <Layout>
      {/* Page Header */}
      <div className="bg-primary py-12 border-b border-border">
        <div className="container">
          <h1 className="text-4xl font-bold mb-4 text-foreground">Post a Request</h1>
          <p className="text-lg text-muted-foreground">Find the perfect freelancer for your project</p>
        </div>
      </div>

      <div className="container py-8">
        <div className="max-w-3xl mx-auto">
          <Card className="bg-card border-border">
            <CardHeader>
              <CardTitle className="text-foreground">Job Details</CardTitle>
              <CardDescription>Provide information about your project</CardDescription>
            </CardHeader>
            <CardContent>
              <form onSubmit={handleSubmit} className="space-y-6">
                <div className="space-y-2">
                  <Label htmlFor="title" className="text-foreground">
                    Job Title <span className="text-destructive">*</span>
                  </Label>
                  <Input
                    id="title"
                    placeholder="e.g., Build a responsive website"
                    value={title}
                    onChange={(e) => setTitle(e.target.value)}
                    required
                    className="bg-background border-border text-foreground"
                  />
                </div>

                <div className="space-y-2">
                  <Label htmlFor="description" className="text-foreground">
                    Description <span className="text-destructive">*</span>
                  </Label>
                  <Textarea
                    id="description"
                    placeholder="Describe your project in detail..."
                    rows={8}
                    value={description}
                    onChange={(e) => setDescription(e.target.value)}
                    required
                    className="bg-background border-border text-foreground"
                  />
                </div>

                <div className="space-y-2">
                  <Label htmlFor="category" className="text-foreground">Category</Label>
                  <Select value={categoryId?.toString() || ""} onValueChange={(value) => setCategoryId(Number(value))}>
                    <SelectTrigger id="category" className="bg-background border-border text-foreground">
                      <SelectValue placeholder="Select a category" />
                    </SelectTrigger>
                    <SelectContent>
                      {categories?.map((cat) => (
                        <SelectItem key={cat.id} value={cat.id.toString()}>
                          {cat.icon} {cat.name}
                        </SelectItem>
                      ))}
                    </SelectContent>
                  </Select>
                </div>

                <div className="grid grid-cols-2 gap-4">
                  <div className="space-y-2">
                    <Label htmlFor="budget" className="text-foreground">Budget ($)</Label>
                    <Input
                      id="budget"
                      type="number"
                      step="0.01"
                      placeholder="0.00"
                      value={budget}
                      onChange={(e) => setBudget(e.target.value)}
                      className="bg-background border-border text-foreground"
                    />
                  </div>

                  <div className="space-y-2">
                    <Label htmlFor="budgetType" className="text-foreground">Budget Type</Label>
                    <Select value={budgetType} onValueChange={(value: "fixed" | "hourly") => setBudgetType(value)}>
                      <SelectTrigger id="budgetType" className="bg-background border-border text-foreground">
                        <SelectValue />
                      </SelectTrigger>
                      <SelectContent>
                        <SelectItem value="fixed">Fixed Price</SelectItem>
                        <SelectItem value="hourly">Hourly Rate</SelectItem>
                      </SelectContent>
                    </Select>
                  </div>
                </div>

                <div className="grid grid-cols-2 gap-4">
                  <div className="space-y-2">
                    <Label htmlFor="duration" className="text-foreground">Duration</Label>
                    <Input
                      id="duration"
                      placeholder="e.g., 2-3 weeks"
                      value={duration}
                      onChange={(e) => setDuration(e.target.value)}
                      className="bg-background border-border text-foreground"
                    />
                  </div>

                  <div className="space-y-2">
                    <Label htmlFor="experienceLevel" className="text-foreground">Experience Level</Label>
                    <Select
                      value={experienceLevel}
                      onValueChange={(value: "entry" | "intermediate" | "expert") => setExperienceLevel(value)}
                    >
                      <SelectTrigger id="experienceLevel" className="bg-background border-border text-foreground">
                        <SelectValue />
                      </SelectTrigger>
                      <SelectContent>
                        <SelectItem value="entry">Entry Level</SelectItem>
                        <SelectItem value="intermediate">Intermediate</SelectItem>
                        <SelectItem value="expert">Expert</SelectItem>
                      </SelectContent>
                    </Select>
                  </div>
                </div>

                <div className="space-y-2">
                  <Label htmlFor="location" className="text-foreground">Location</Label>
                  <Input
                    id="location"
                    placeholder="e.g., New York, USA"
                    value={location}
                    onChange={(e) => setLocation(e.target.value)}
                    className="bg-background border-border text-foreground"
                  />
                </div>

                <div className="flex items-center space-x-2">
                  <Switch id="remote" checked={remote} onCheckedChange={setRemote} />
                  <Label htmlFor="remote" className="cursor-pointer text-foreground">
                    Remote work available
                  </Label>
                </div>

                <div className="flex gap-3 pt-4">
                  <Button type="submit" disabled={createJobMutation.isPending} className="flex-1 bg-secondary text-primary hover:bg-secondary/90">
                    {createJobMutation.isPending ? (
                      <>
                        <Loader2 className="mr-2 h-4 w-4 animate-spin" />
                        Posting...
                      </>
                    ) : (
                      "Post Job"
                    )}
                  </Button>
                  <Button type="button" variant="outline" onClick={() => navigate("/jobs")} className="border-accent text-accent hover:bg-accent hover:text-white">
                    Cancel
                  </Button>
                </div>
              </form>
            </CardContent>
          </Card>
        </div>
      </div>
    </Layout>
  );
}

