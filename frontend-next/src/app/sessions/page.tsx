"use client";

import { useEffect, useState } from "react";
import { useRouter } from "next/navigation";
import { motion } from "framer-motion";
import { Calendar, ArrowLeft, Clock, User } from "lucide-react";
import { Card, CardHeader, CardContent, CardTitle } from "@/components/ui/card";
import { Skeleton } from "@/components/ui/skeleton";
import { Button } from "@/components/ui/button";

export default function SessionsPage() {
  const [loading, setLoading] = useState(true);
  const router = useRouter();

  // Simule un chargement de 1 seconde
  useEffect(() => {
    const timer = setTimeout(() => setLoading(false), 1000);
    return () => clearTimeout(timer);
  }, []);

  const sessions = [
    {
      titre: "React Avancé",
      formateur: "Jean Dupont",
      date: "10 Octobre 2025",
      heure: "09h00 - 12h00",
      statut: "À venir",
    },
    {
      titre: "Gestion de projet agile",
      formateur: "Sophie Martin",
      date: "14 Octobre 2025",
      heure: "13h00 - 16h00",
      statut: "Planifiée",
    },
    {
      titre: "Communication interne efficace",
      formateur: "Andria Loria",
      date: "20 Octobre 2025",
      heure: "10h00 - 12h30",
      statut: "À venir",
    },
  ];

  return (
    <motion.div
      className="p-6 min-h-screen bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100"
      initial={{ opacity: 0 }}
      animate={{ opacity: 1 }}
      transition={{ duration: 0.3 }}
    >
      {/* HEADER */}
      <div className="flex items-center justify-between mb-6">
        {/* Bouton retour + Titre */}
        <div className="flex items-center gap-3">
          <Button
            onClick={() => router.push("/home")}
            variant="outline"
            className="flex items-center gap-2 bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 transition"
          >
            <ArrowLeft size={16} />
            Retour
          </Button>
          <div className="flex items-center gap-2">
            <Calendar className="text-blue-500" size={22} />
            <h1 className="text-2xl font-bold">Mes Sessions</h1>
          </div>
        </div>
      </div>

      {/* LISTE DES SESSIONS */}
      {loading ? (
        <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
          {[...Array(3)].map((_, i) => (
            <Skeleton key={i} className="h-40 rounded-lg" />
          ))}
        </div>
      ) : (
        <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
          {sessions.map((session, index) => (
            <motion.div
              key={index}
              initial={{ opacity: 0, y: 10 }}
              animate={{ opacity: 1, y: 0 }}
              transition={{ delay: index * 0.1 }}
            >
              <Card className="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 shadow-sm hover:shadow-md transition">
                <CardHeader>
                  <CardTitle className="flex justify-between items-center">
                    <span>{session.titre}</span>
                    <span
                      className={`text-xs font-medium px-2 py-1 rounded-full ${
                        session.statut === "À venir"
                          ? "bg-blue-100 text-blue-600 dark:bg-blue-800 dark:text-blue-100"
                          : "bg-green-100 text-green-600 dark:bg-green-800 dark:text-green-100"
                      }`}
                    >
                      {session.statut}
                    </span>
                  </CardTitle>
                </CardHeader>
                <CardContent className="space-y-2 text-sm text-slate-600 dark:text-slate-300">
                  <div className="flex items-center gap-2">
                    <Calendar size={16} className="text-blue-500" />
                    <span>{session.date}</span>
                  </div>
                  <div className="flex items-center gap-2">
                    <Clock size={16} className="text-amber-500" />
                    <span>{session.heure}</span>
                  </div>
                  <div className="flex items-center gap-2">
                    <User size={16} className="text-purple-500" />
                    <span>{session.formateur}</span>
                  </div>
                </CardContent>
              </Card>
            </motion.div>
          ))}
        </div>
      )}
    </motion.div>
  );
}
