"use client";

import { useTheme } from "next-themes";
import { Bell, Settings, Sun, Moon } from "lucide-react";
import { motion } from "framer-motion";
import UserMenu from "@/components/UserMenu";

export default function Topbar() {
  const { theme, setTheme } = useTheme();

  return (
    <motion.header
      initial={{ y: -40, opacity: 0 }}
      animate={{ y: 0, opacity: 1 }}
      transition={{ duration: 0.4 }}
      className="flex items-center justify-between bg-white dark:bg-slate-900 text-slate-800 dark:text-slate-100 px-6 py-3 shadow-sm border-b border-slate-200 dark:border-slate-700 sticky top-0 z-40"
    >
      {/* ================= LEFT ================= */}
      <h2 className="text-lg font-semibold">Tableau de bord</h2>

      {/* ================= RIGHT ================= */}
      <div className="flex items-center gap-4">
        {/* Toggle Theme */}
        <button
          onClick={() => setTheme(theme === "light" ? "dark" : "light")}
          className="p-2 rounded-md hover:bg-slate-100 dark:hover:bg-slate-800 transition"
        >
          {theme === "light" ? <Moon size={18} /> : <Sun size={18} />}
        </button>

        {/* Notifications */}
        <button className="relative p-2 rounded-md hover:bg-slate-100 dark:hover:bg-slate-800 transition">
          <Bell size={18} />
          <span className="absolute top-1 right-1 w-2 h-2 bg-red-500 rounded-full"></span>
        </button>

        {/* Settings */}
        <button className="p-2 rounded-md hover:bg-slate-100 dark:hover:bg-slate-800 transition">
          <Settings size={18} />
        </button>

        {/* Menu utilisateur (profil) */}
        <UserMenu />
      </div>
    </motion.header>
  );
}
