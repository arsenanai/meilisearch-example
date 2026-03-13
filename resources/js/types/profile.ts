export interface Profile {
  id: number;
  username: string;
  name: string | null;
  bio: string | null;
  email: string;
  likes_count: number;
  last_scraped_at: string | null;
}
