// src/store/userStore.ts
import { create } from "zustand";

interface User {
  name: string;
  email: string;
}

interface UserStore {
  user: User | null;
  isLoggedIn: boolean;
  login: (email: string, password: string) => boolean;
  logout: () => void;
}

export const useUserStore = create<UserStore>((set) => ({
  user: null,
  isLoggedIn: false,

  // Simulation de login (temporaire)
  login: (email, password) => {
    if (email === "andrialori47@mail.com" && password === "1234") {
      set({
        user: { name: "Andria Lori", email },
        isLoggedIn: true,
      });
      return true;
    }
    return false;
  },

  logout: () => {
    set({ user: null, isLoggedIn: false });
  },
}));
