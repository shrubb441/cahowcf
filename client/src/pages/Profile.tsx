import { useAuth } from "@/_core/hooks/useAuth";
import { Badge } from "@/components/ui/badge";
import { Button } from "@/components/ui/button";
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from "@/components/ui/card";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from "@/components/ui/select";
import { Separator } from "@/components/ui/separator";
import { Textarea } from "@/components/ui/textarea";
import Layout from "@/components/Layout";
import { getLoginUrl } from "@/const";
import { trpc } from "@/lib/trpc";
import { Briefcase, Loader2, MapPin, Star } from "lucide-react";
import { useEffect, useState } from "react";
import { toast } from "sonner";

export default function Profile() {
  const { user, isAuthenticated } = useAuth();

  const [name, setName] = useState("");
  const [bio, setBio] = useState("");
  const [title, setTitle] = useState("");
  const [location, setLocation] = useState("");
  const [website, setWebsite] = useState("");
  const [phone, setPhone] = useState("");
  const [hourlyRate, setHourlyRate] = useState("");
  const [userType, setUserType] = useState<"client" | "freelancer" | "both">("client");

  const updateProfileMutation = trpc.users.updateProfile.useMutation();
  const utils = trpc.useUtils();

  useEffect(() => {
    if (user) {
      setName(user.name || "");
      setBio(user.bio || "");
      setTitle(user.title || "");
      setLocation(user.location || "");
      setWebsite(user.website || "");
      setPhone(user.phone || "");
      setHourlyRate(user.hourlyRate ? (user.hourlyRate / 100).toString() : "");
      setUserType(user.userType || "client");
    }
  }, [user]);

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault();

    try {
      const rateCents = hourlyRate ? Math.round(parseFloat(hourlyRate) * 100) : undefined;

      await updateProfileMutation.mutateAsync({
        name: name || undefined,
        bio: bio || undefined,
        title: title || undefined,
        location: location || undefined,
        website: website || undefined,
        phone: phone || undefined,
        hourlyRate: rateCents,
        userType,
      });

      toast.success("Profile updated successfully!");
      utils.auth.me.invalidate();
    } catch (error) {
      toast.error("Failed to update profile. Please try again.");
      console.error(error);
    }
  };

  const formatRating = (rating: number | null | undefined) => {
    if (!rating) return "0.0";
    return (rating / 100).toFixed(1);
  };

  if (!isAuthenticated) {
    return (
      <Layout>
        <div className="container py-16">
          <Card className="max-w-md mx-auto bg-card border-border">
            <CardHeader>
              <CardTitle className="text-foreground">Sign In Required</CardTitle>
              <CardDescription>You need to be signed in to view your profile</CardDescription>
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
          <h1 className="text-4xl font-bold mb-4 text-foreground">My Profile</h1>
          <p className="text-lg text-muted-foreground">Manage your account information and settings</p>
        </div>
      </div>

      <div className="container py-8">
        <div className="grid lg:grid-cols-3 gap-8">
          {/* Profile Stats */}
          <div className="lg:col-span-1 space-y-6">
            <Card className="bg-card border-border">
              <CardHeader>
                <CardTitle className="text-foreground">Profile Stats</CardTitle>
              </CardHeader>
              <CardContent className="space-y-4">
                <div className="flex items-center gap-2">
                  <Star className="h-5 w-5 fill-secondary text-secondary" />
                  <div>
                    <div className="text-sm text-muted-foreground">Rating</div>
                    <div className="font-semibold text-foreground">
                      {formatRating(user?.rating)} ({user?.reviewCount || 0} reviews)
                    </div>
                  </div>
                </div>

                <Separator className="bg-border" />

                <div className="flex items-center gap-2">
                  <Briefcase className="h-5 w-5 text-muted-foreground" />
                  <div>
                    <div className="text-sm text-muted-foreground">Jobs Completed</div>
                    <div className="font-semibold text-foreground">{user?.completedJobs || 0}</div>
                  </div>
                </div>

                <Separator className="bg-border" />

                <div className="flex items-center gap-2">
                  <MapPin className="h-5 w-5 text-muted-foreground" />
                  <div>
                    <div className="text-sm text-muted-foreground">Location</div>
                    <div className="font-semibold text-foreground">{user?.location || "Not set"}</div>
                  </div>
                </div>

                {user?.verified && (
                  <>
                    <Separator className="bg-border" />
                    <Badge variant="secondary" className="w-full justify-center bg-accent text-white">
                      ✓ Verified Account
                    </Badge>
                  </>
                )}
              </CardContent>
            </Card>
          </div>

          {/* Edit Profile Form */}
          <div className="lg:col-span-2">
            <Card className="bg-card border-border">
              <CardHeader>
                <CardTitle className="text-foreground">Edit Profile</CardTitle>
                <CardDescription>Update your personal information</CardDescription>
              </CardHeader>
              <CardContent>
                <form onSubmit={handleSubmit} className="space-y-6">
                  <div className="space-y-2">
                    <Label htmlFor="userType" className="text-foreground">Account Type</Label>
                    <Select value={userType} onValueChange={(value: "client" | "freelancer" | "both") => setUserType(value)}>
                      <SelectTrigger id="userType" className="bg-background border-border text-foreground">
                        <SelectValue />
                      </SelectTrigger>
                      <SelectContent>
                        <SelectItem value="client">Client (Post Jobs)</SelectItem>
                        <SelectItem value="freelancer">Freelancer (Bid on Jobs)</SelectItem>
                        <SelectItem value="both">Both</SelectItem>
                      </SelectContent>
                    </Select>
                  </div>

                  <div className="space-y-2">
                    <Label htmlFor="name" className="text-foreground">Full Name</Label>
                    <Input id="name" value={name} onChange={(e) => setName(e.target.value)} className="bg-background border-border text-foreground" />
                  </div>

                  <div className="space-y-2">
                    <Label htmlFor="title" className="text-foreground">Professional Title</Label>
                    <Input
                      id="title"
                      placeholder="e.g., Full Stack Developer"
                      value={title}
                      onChange={(e) => setTitle(e.target.value)}
                      className="bg-background border-border text-foreground"
                    />
                  </div>

                  <div className="space-y-2">
                    <Label htmlFor="bio" className="text-foreground">Bio</Label>
                    <Textarea
                      id="bio"
                      placeholder="Tell us about yourself and your expertise..."
                      rows={5}
                      value={bio}
                      onChange={(e) => setBio(e.target.value)}
                      className="bg-background border-border text-foreground"
                    />
                  </div>

                  <div className="grid grid-cols-2 gap-4">
                    <div className="space-y-2">
                      <Label htmlFor="location" className="text-foreground">Location</Label>
                      <Input
                        id="location"
                        placeholder="City, Country"
                        value={location}
                        onChange={(e) => setLocation(e.target.value)}
                        className="bg-background border-border text-foreground"
                      />
                    </div>

                    <div className="space-y-2">
                      <Label htmlFor="hourlyRate" className="text-foreground">Hourly Rate ($)</Label>
                      <Input
                        id="hourlyRate"
                        type="number"
                        step="0.01"
                        placeholder="0.00"
                        value={hourlyRate}
                        onChange={(e) => setHourlyRate(e.target.value)}
                        className="bg-background border-border text-foreground"
                      />
                    </div>
                  </div>

                  <div className="space-y-2">
                    <Label htmlFor="website" className="text-foreground">Website</Label>
                    <Input
                      id="website"
                      type="url"
                      placeholder="https://example.com"
                      value={website}
                      onChange={(e) => setWebsite(e.target.value)}
                      className="bg-background border-border text-foreground"
                    />
                  </div>

                  <div className="space-y-2">
                    <Label htmlFor="phone" className="text-foreground">Phone</Label>
                    <Input
                      id="phone"
                      type="tel"
                      placeholder="+1 (555) 123-4567"
                      value={phone}
                      onChange={(e) => setPhone(e.target.value)}
                      className="bg-background border-border text-foreground"
                    />
                  </div>

                  <div className="flex gap-3 pt-4">
                    <Button type="submit" disabled={updateProfileMutation.isPending} className="flex-1 bg-secondary text-primary hover:bg-secondary/90">
                      {updateProfileMutation.isPending ? (
                        <>
                          <Loader2 className="mr-2 h-4 w-4 animate-spin" />
                          Saving...
                        </>
                      ) : (
                        "Save Changes"
                      )}
                    </Button>
                  </div>
                </form>
              </CardContent>
            </Card>
          </div>
        </div>
      </div>
    </Layout>
  );
}

