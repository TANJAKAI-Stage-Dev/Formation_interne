"use client";

import { useEffect, useState } from "react";
import { useRouter } from "next/navigation";
import { motion } from "framer-motion";
import { Progress } from "@/components/ui/progress";
import { Card, CardHeader, CardContent, CardTitle } from "@/components/ui/card";
import { Skeleton } from "@/components/ui/skeleton";
import { Award, Star, ArrowLeft } from "lucide-react";
import { Button } from "@/components/ui/button";

export default function CompetencesPage() {
  const [loading, setLoading] = useState(true);
  const router = useRouter();

  // Simulation d’un chargement de 1 seconde
  useEffect(() => {
    const timer = setTimeout(() => setLoading(false), 1000);
    return () => clearTimeout(timer);
  }, []);

  const competences = [
    {
      nom: "React.js",
      description: "Création de composants dynamiques et gestion d’état.",
      progression: 90,
      niveau: "Avancé",
    },
    {
      nom: "Next.js",
      description: "Développement d’applications web modernes avec SSR.",
      progression: 75,
      niveau: "Intermédiaire",
    },
    {
      nom: "Tailwind CSS",
      description: "Design moderne et réactif avec un framework utilitaire.",
      progression: 100,
      niveau: "Expert",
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
        {/* Bouton Retour */}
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
            <Award className="text-blue-500" size={22} />
            <h1 className="text-2xl font-bold">Mes Compétences</h1>
          </div>
        </div>
      </div>

      {/* LISTE DE COMPÉTENCES */}
      {loading ? (
        <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
          {[...Array(3)].map((_, i) => (
            <Skeleton key={i} className="h-40 rounded-lg" />
          ))}
        </div>
      ) : (
        <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
          {competences.map((comp, index) => (
            <motion.div
              key={index}
              initial={{ opacity: 0, y: 10 }}
              animate={{ opacity: 1, y: 0 }}
              transition={{ delay: index * 0.1 }}
            >
              <Card className="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 shadow-sm hover:shadow-md transition">
                <CardHeader>
                  <CardTitle className="flex items-center justify-between">
                    <span>{comp.nom}</span>
                    <span className="text-xs text-slate-500 dark:text-slate-400">
                      {comp.niveau}
                    </span>
                  </CardTitle>
                </CardHeader>
                <CardContent>
                  <p className="text-sm text-slate-600 dark:text-slate-300 mb-3">
                    {comp.description}
                  </p>
                  <Progress value={comp.progression} className="mb-2" />
                  <div className="flex justify-between items-center text-xs text-slate-500">
                    <span>{comp.progression}% validé</span>
                    <Star
                      size={14}
                      className={`${
                        comp.progression === 100
                          ? "text-yellow-400"
                          : "text-slate-400"
                      }`}
                    />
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
