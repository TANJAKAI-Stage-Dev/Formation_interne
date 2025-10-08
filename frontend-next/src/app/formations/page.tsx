"use client";

import { useEffect, useState } from "react";
import { useRouter } from "next/navigation";
import { motion } from "framer-motion";
import { Progress } from "@/components/ui/progress";
import { Card, CardHeader, CardContent, CardTitle } from "@/components/ui/card";
import { Skeleton } from "@/components/ui/skeleton";
import { Search, BookOpen, ArrowLeft } from "lucide-react";
import { Button } from "@/components/ui/button";

export default function FormationsPage() {
  const [loading, setLoading] = useState(true);
  const router = useRouter();

  // Simulation du chargement
  useEffect(() => {
    const timer = setTimeout(() => setLoading(false), 1000);
    return () => clearTimeout(timer);
  }, []);

  const formations = [
    {
      titre: "React Avancé",
      description: "Approfondir vos connaissances sur React et les hooks.",
      progression: 80,
      niveau: "Intermédiaire",
    },
    {
      titre: "Next.js & API",
      description: "Créer des applications fullstack avec Next.js.",
      progression: 45,
      niveau: "Avancé",
    },
    {
      titre: "Tailwind CSS Pro",
      description: "Maîtriser le design responsive et moderne.",
      progression: 100,
      niveau: "Débutant",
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
      <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between mb-6 gap-4">
        {/* Ligne 1 : Bouton retour + Titre */}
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
            <BookOpen className="text-blue-500" size={22} />
            <h1 className="text-2xl font-bold">Mes Formations</h1>
          </div>
        </div>

        {/* Ligne 2 : Barre de recherche */}
        <div className="relative w-full sm:w-64">
          <Search className="absolute left-3 top-2.5 text-slate-400" size={18} />
          <input
            type="text"
            placeholder="Rechercher une formation..."
            className="w-full pl-9 pr-3 py-2 rounded-md bg-slate-100 dark:bg-slate-800 text-sm focus:outline-none focus:ring-2 focus:ring-slate-400 dark:focus:ring-slate-600"
          />
        </div>
      </div>

      {/* LISTE DES FORMATIONS */}
      {loading ? (
        // Skeletons pendant le chargement
        <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
          {[...Array(3)].map((_, i) => (
            <Skeleton key={i} className="h-40 rounded-lg" />
          ))}
        </div>
      ) : (
        <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
          {formations.map((formation, index) => (
            <motion.div
              key={index}
              initial={{ opacity: 0, y: 10 }}
              animate={{ opacity: 1, y: 0 }}
              transition={{ delay: index * 0.1 }}
            >
              <Card className="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 shadow-sm hover:shadow-md transition">
                <CardHeader>
                  <CardTitle className="flex justify-between items-center">
                    <span>{formation.titre}</span>
                    <span className="text-xs text-slate-500 dark:text-slate-400">
                      {formation.niveau}
                    </span>
                  </CardTitle>
                </CardHeader>
                <CardContent>
                  <p className="text-sm text-slate-600 dark:text-slate-300 mb-2">
                    {formation.description}
                  </p>
                  <Progress value={formation.progression} className="mb-2" />
                  <p className="text-xs text-slate-500">
                    {formation.progression}% complété
                  </p>
                  <button className="mt-3 text-sm font-medium text-blue-600 dark:text-blue-400 hover:underline">
                    Continuer →
                  </button>
                </CardContent>
              </Card>
            </motion.div>
          ))}
        </div>
      )}
    </motion.div>
  );
}
