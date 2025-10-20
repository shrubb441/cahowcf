import { useAuth } from "@/_core/hooks/useAuth";
import { Button } from "@/components/ui/button";
import {
  DropdownMenu,
  DropdownMenuContent,
  DropdownMenuItem,
  DropdownMenuSeparator,
  DropdownMenuTrigger,
} from "@/components/ui/dropdown-menu";
import { APP_LOGO, getLoginUrl } from "@/const";
import { trpc } from "@/lib/trpc";
import { Briefcase, Heart, Menu, MessageSquare, Plus, Search, User } from "lucide-react";
import { ReactNode } from "react";
import { Link, useLocation } from "wouter";

interface LayoutProps {
  children: ReactNode;
}

export default function Layout({ children }: LayoutProps) {
  const { user, isAuthenticated } = useAuth();
  const [location] = useLocation();
  const logoutMutation = trpc.auth.logout.useMutation();

  const handleLogout = async () => {
    await logoutMutation.mutateAsync();
    window.location.href = "/";
  };

  return (
    <div className="min-h-screen flex flex-col bg-background">
      {/* Header */}
      <header className="sticky top-0 z-50 w-full" style={{ backgroundColor: '#07003f', borderBottom: '1px solid rgba(108, 120, 128, 0.3)' }}>
        <div className="container flex h-16 items-center justify-between">
          {/* Logo */}
          <Link href="/">
            <div className="flex items-center space-x-2 hover:opacity-80 transition-opacity cursor-pointer">
              <img src="/cahow-logo-header.png" alt="CAHOW" className="h-10 w-auto" />
            </div>
          </Link>

          {/* Desktop Navigation */}
          <nav className="hidden md:flex items-center space-x-6">
            <Link href="/" className={`text-sm font-medium transition-colors hover:text-secondary ${location === "/" ? "text-secondary" : "text-foreground"}`}>
              Home
            </Link>
            <Link href="/jobs" className={`text-sm font-medium transition-colors hover:text-secondary ${location === "/jobs" ? "text-secondary" : "text-foreground"}`}>
              Requests Bulletin
            </Link>
            <Link href="/freelancers" className={`text-sm font-medium transition-colors hover:text-secondary ${location === "/freelancers" ? "text-secondary" : "text-foreground"}`}>
              Find An Expert
            </Link>
          </nav>

          {/* Right Side Actions */}
          <div className="flex items-center space-x-4">
            {isAuthenticated ? (
              <>
                <Button size="sm" className="bg-accent text-white hover:bg-accent/90 hidden sm:inline-flex" asChild>
                  <Link href="/profile">List a Service</Link>
                </Button>
                <Button size="sm" className="bg-secondary text-primary hover:bg-secondary/90" asChild>
                  <Link href="/post-job">Post a Request</Link>
                </Button>

                <Button variant="ghost" size="icon" className="text-foreground hover:text-secondary" asChild>
                  <Link href="/messages">
                    <MessageSquare className="h-5 w-5" />
                  </Link>
                </Button>

                <Button variant="ghost" size="icon" className="text-foreground hover:text-secondary" asChild>
                  <Link href="/favorites">
                    <Heart className="h-5 w-5" />
                  </Link>
                </Button>

                <DropdownMenu>
                  <DropdownMenuTrigger asChild>
                    <Button variant="ghost" size="icon" className="rounded-full">
                      {user?.avatar ? (
                        <img src={user.avatar} alt={user.name || "User"} className="h-8 w-8 rounded-full object-cover" />
                      ) : (
                        <User className="h-5 w-5" />
                      )}
                    </Button>
                  </DropdownMenuTrigger>
                  <DropdownMenuContent align="end" className="w-56">
                    <div className="px-2 py-1.5 text-sm font-medium">{user?.name || "User"}</div>
                    <DropdownMenuSeparator />
                    <DropdownMenuItem asChild>
                      <Link href="/profile" className="flex items-center w-full">
                        <User className="mr-2 h-4 w-4" />
                        <span>My Profile</span>
                      </Link>
                    </DropdownMenuItem>
                    <DropdownMenuItem asChild>
                      <Link href="/my-jobs" className="flex items-center w-full">
                        <Briefcase className="mr-2 h-4 w-4" />
                        <span>My Jobs</span>
                      </Link>
                    </DropdownMenuItem>
                    <DropdownMenuItem asChild>
                      <Link href="/my-bids" className="flex items-center w-full">
                        <Search className="mr-2 h-4 w-4" />
                        <span>My Bids</span>
                      </Link>
                    </DropdownMenuItem>
                    <DropdownMenuSeparator />
                    <DropdownMenuItem onClick={handleLogout}>
                      <span>Logout</span>
                    </DropdownMenuItem>
                  </DropdownMenuContent>
                </DropdownMenu>
              </>
            ) : (
              <>
                <Button variant="ghost" size="sm" className="text-foreground hover:text-secondary" asChild>
                  <a href={getLoginUrl()}>
                    <User className="h-4 w-4 mr-2" />
                    Sign In
                  </a>
                </Button>
                <Button size="sm" className="bg-accent text-white hover:bg-accent/90 hidden sm:inline-flex" asChild>
                  <Link href="/profile">List a Service</Link>
                </Button>
                <Button size="sm" className="bg-secondary text-primary hover:bg-secondary/90" asChild>
                  <a href={getLoginUrl()}>Post a Request</a>
                </Button>
              </>
            )}

            {/* Mobile Menu */}
            <DropdownMenu>
              <DropdownMenuTrigger asChild className="md:hidden">
                <Button variant="ghost" size="icon">
                  <Menu className="h-5 w-5" />
                </Button>
              </DropdownMenuTrigger>
              <DropdownMenuContent align="end" className="w-56">
                <DropdownMenuItem asChild>
                  <Link href="/jobs" className="w-full">Find Jobs</Link>
                </DropdownMenuItem>
                <DropdownMenuItem asChild>
                  <Link href="/freelancers" className="w-full">Find Freelancers</Link>
                </DropdownMenuItem>
                <DropdownMenuItem asChild>
                  <Link href="/services" className="w-full">Browse Services</Link>
                </DropdownMenuItem>
              </DropdownMenuContent>
            </DropdownMenu>
          </div>
        </div>
      </header>

      {/* Main Content */}
      <main className="flex-1">{children}</main>

      {/* Footer */}
      <footer className="border-t border-border bg-card py-12 mt-auto">
        <div className="container">
          <div className="grid grid-cols-1 md:grid-cols-4 gap-8">
            <div>
              <img src={APP_LOGO} alt="CAHOW" className="h-8 w-auto mb-4" />
              <p className="text-sm text-muted-foreground">
                Connect with talented freelancers and find your next opportunity.
              </p>
            </div>
            <div>
              <h3 className="font-semibold mb-3">For Clients</h3>
              <ul className="space-y-2 text-sm text-muted-foreground">
                <li>
                  <Link href="/post-job" className="hover:text-primary">Post a Job</Link>
                </li>
                <li>
                  <Link href="/freelancers" className="hover:text-primary">Find Freelancers</Link>
                </li>
                <li>
                  <Link href="/services" className="hover:text-primary">Browse Services</Link>
                </li>
              </ul>
            </div>
            <div>
              <h3 className="font-semibold mb-3">For Freelancers</h3>
              <ul className="space-y-2 text-sm text-muted-foreground">
                <li>
                  <Link href="/jobs" className="hover:text-primary">Find Work</Link>
                </li>
                <li>
                  <Link href="/profile" className="hover:text-primary">Create Profile</Link>
                </li>
              </ul>
            </div>
            <div>
              <h3 className="font-semibold mb-3">Company</h3>
              <ul className="space-y-2 text-sm text-muted-foreground">
                <li>
                  <a href="#" className="hover:text-primary">About</a>
                </li>
                <li>
                  <a href="#" className="hover:text-primary">Contact</a>
                </li>
                <li>
                  <a href="#" className="hover:text-primary">Terms</a>
                </li>
                <li>
                  <a href="#" className="hover:text-primary">Privacy</a>
                </li>
              </ul>
            </div>
          </div>
          <div className="mt-8 pt-8 border-t text-center text-sm text-muted-foreground">
            © {new Date().getFullYear()} CAHOW. All rights reserved.
          </div>
        </div>
      </footer>
    </div>
  );
}

