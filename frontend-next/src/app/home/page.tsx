"use client";

import { useEffect, useState } from "react";
import { useRouter } from "next/navigation";
import {
  Card,
  CardHeader,
  CardContent,
  CardTitle,
} from "@/components/ui/card";
import { Progress } from "@/components/ui/progress";
import { Skeleton } from "@/components/ui/skeleton";
import Sidebar from "@/components/ui/sidebar";
import Topbar from "@/components/ui/Topbar";
import { motion, AnimatePresence } from "framer-motion";

export default function HomePage() {
  const router = useRouter();
  const [loading, setLoading] = useState(true);

  // Gestion du chargement (effet de skeleton)
  useEffect(() => {
    const timer = setTimeout(() => setLoading(false), 1000);
    return () => clearTimeout(timer);
  }, []);

  // Fonction de déconnexion
  const handleLogout = () => {
    router.push("/login");
  };

  return (
    <div className="flex bg-slate-50 dark:bg-slate-950 min-h-screen text-slate-800 dark:text-slate-100">
      {/* Sidebar */}
      <Sidebar onLogout={handleLogout} />

      {/* Contenu principal */}
      <div className="flex-1 flex flex-col">
        <Topbar />

        <main className="flex-1 p-8 overflow-y-auto">
          <AnimatePresence mode="wait">
            {loading ? (
              // 🦴 Skeleton (chargement)
              <motion.div
                key="skeleton"
                initial={{ opacity: 0 }}
                animate={{ opacity: 1 }}
                exit={{ opacity: 0 }}
                transition={{ duration: 0.4 }}
                className="grid grid-cols-1 md:grid-cols-3 gap-6"
              >
                {[1, 2, 3].map((i) => (
                  <Card key={i} className="p-6 shadow-sm">
                    <Skeleton className="h-6 w-1/3 mb-4" />
                    <Skeleton className="h-8 w-1/4 mb-2" />
                    <Skeleton className="h-4 w-3/4" />
                    <Skeleton className="h-2 w-full mt-6" />
                  </Card>
                ))}
              </motion.div>
            ) : (
              // ✅ Contenu principal après chargement
              <motion.div
                key="content"
                initial={{ opacity: 0, y: 10 }}
                animate={{ opacity: 1, y: 0 }}
                exit={{ opacity: 0, y: -10 }}
                transition={{ duration: 0.5 }}
                className="grid grid-cols-1 md:grid-cols-3 gap-6"
              >
                {/* ----------- Carte 1 : Formations suivies ----------- */}
                <Card className="shadow-md bg-white dark:bg-slate-900">
                  <CardHeader>
                    <CardTitle className="flex items-center gap-2">
                      <span>📚 Formations suivies</span>
                    </CardTitle>
                  </CardHeader>
                  <CardContent>
                    <p className="text-4xl font-bold">12</p>
                    <p className="text-sm text-slate-500">
                      Total de formations suivies
                    </p>
                    <Progress value={80} className="mt-3" />
                    <p className="text-sm mt-1 text-slate-500">80% complété</p>
                  </CardContent>
                </Card>

                {/* ----------- Carte 2 : Compétences validées ----------- */}
                <Card className="shadow-md bg-white dark:bg-slate-900">
                  <CardHeader>
                    <CardTitle className="flex items-center gap-2">
                      <span>🎯 Compétences validées</span>
                    </CardTitle>
                  </CardHeader>
                  <CardContent>
                    <p className="text-4xl font-bold">8</p>
                    <p className="text-sm text-slate-500">
                      Badges et certifications
                    </p>
                    <Progress value={65} className="mt-3" />
                    <p className="text-sm mt-1 text-slate-500">
                      65% des objectifs atteints
                    </p>
                  </CardContent>
                </Card>

                {/* ----------- Carte 3 : Sessions à venir ----------- */}
                <Card className="shadow-md bg-white dark:bg-slate-900">
                  <CardHeader>
                    <CardTitle className="flex items-center gap-2">
                      <span>🧠 Sessions à venir</span>
                    </CardTitle>
                  </CardHeader>
                  <CardContent>
                    <p className="text-4xl font-bold">3</p>
                    <p className="text-sm text-slate-500">
                      Formations planifiées
                    </p>
                    <ul className="mt-3 text-sm text-slate-700 dark:text-slate-300 list-disc pl-4">
                      <li>React Avancé - 10 Oct</li>
                      <li>Gestion de projet - 14 Oct</li>
                      <li>Communication interne - 20 Oct</li>
                    </ul>
                  </CardContent>
                </Card>
              </motion.div>
            )}
          </AnimatePresence>
        </main>
      </div>
    </div>
  );
}
