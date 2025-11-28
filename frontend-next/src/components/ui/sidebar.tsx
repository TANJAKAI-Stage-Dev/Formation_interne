"use client";

import { useState } from "react";
import Link from "next/link";
import { useRouter } from "next/navigation";
import { motion } from "framer-motion";
import {
  LayoutDashboard,
  BookOpen,
  Award,
  Calendar,
  LogOut,
  ChevronLeft,
  ChevronRight,
} from "lucide-react";
import { Button } from "@/components/ui/button";
import { useUserStore } from "@/store/userStore";

// ✅ Définition du type des props
interface SidebarProps {
  onLogout?: () => void; // facultatif mais typé
}

export default function Sidebar({ onLogout }: SidebarProps) {
  const [open, setOpen] = useState(true);
  const router = useRouter();
  const { logout } = useUserStore();

  const handleLogout = () => {
    logout(); // efface l’état utilisateur
    if (onLogout) onLogout(); // appelle la fonction parent si fournie
    router.push("/login"); // redirige vers login
  };
  
  const menuItems = [
    { name: "Dashboard", icon: <LayoutDashboard size={20} />, path: "/home" },
    { name: "Formations", icon: <BookOpen size={20} />, path: "/formations" },
    { name: "Compétences", icon: <Award size={20} />, path: "/competences" },
    { name: "Sessions", icon: <Calendar size={20} />, path: "/sessions" },
  ];

  return (
    <motion.aside
      animate={{ width: open ? 220 : 70 }}
      className="h-screen bg-slate-900 text-white flex flex-col p-4 shadow-lg transition-all"
    >
      {/* Header */}
      <div className="flex items-center justify-between mb-6">
        <h1
          className={`text-lg font-bold transition-all duration-300 ${
            open ? "opacity-100" : "opacity-0 w-0"
          }`}
        >
          Formation
        </h1>
        <button
          onClick={() => setOpen(!open)}
          className="p-2 rounded-md hover:bg-slate-800 transition"
        >
          {open ? <ChevronLeft size={18} /> : <ChevronRight size={18} />}
        </button>
      </div>

      {/* Menu */}
      <nav className="flex-1 space-y-2">
        {menuItems.map((item, i) => (
          <Link
            key={i}
            href={item.path}
            className="flex items-center gap-3 text-sm font-medium px-3 py-2 rounded-md hover:bg-slate-800 transition-colors"
          >
            {item.icon}
            {open && <span>{item.name}</span>}
          </Link>
        ))}
      </nav>

      {/* Logout */}
      <div className="mt-auto">
        <Button
          onClick={handleLogout}
          variant="destructive"
          className="w-full flex items-center justify-center gap-2"
        >
          <LogOut size={18} />
          {open && <span>Déconnexion</span>}
        </Button>
      </div>
    </motion.aside>
  );
}
