"use client";

import { useRouter } from "next/navigation";
import { useEffect, useState } from "react";
import { motion } from "framer-motion";
import { Card, CardHeader, CardContent, CardTitle } from "@/components/ui/card";
import { Skeleton } from "@/components/ui/skeleton";
import { Button } from "@/components/ui/button";
import { ArrowLeft, User, Mail, Calendar, Settings } from "lucide-react";

export default function AccountPage() {
  const router = useRouter();
  const [loading, setLoading] = useState(true);

  // Simulation du chargement
  useEffect(() => {
    const timer = setTimeout(() => setLoading(false), 1000);
    return () => clearTimeout(timer);
  }, []);

  // Données utilisateur fictives
  const user = {
    nom: "Andria Lori",
    email: "andrialori47@mail.com",
    poste: "Développeur Frontend",
    dateInscription: "Mars 2024",
  };

  return (
    <motion.div
      className="p-6 min-h-screen bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100"
      initial={{ opacity: 0 }}
      animate={{ opacity: 1 }}
      transition={{ duration: 0.3 }}
    >
      {/* HEADER */}
      <div className="flex items-center justify-between mb-6">
        {/* Bouton Retour + Titre */}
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
            <User className="text-blue-500" size={22} />
            <h1 className="text-2xl font-bold">Mon compte</h1>
          </div>
        </div>
      </div>

      {/* CONTENU */}
      {loading ? (
        <Skeleton className="h-48 rounded-lg" />
      ) : (
        <Card className="max-w-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 shadow-sm hover:shadow-md transition">
          <CardHeader>
            <CardTitle className="flex items-center gap-2">
              <User size={20} />
              Informations personnelles
            </CardTitle>
          </CardHeader>
          <CardContent className="space-y-4">
            <div className="flex items-center gap-3">
              <User className="text-blue-500" size={18} />
              <p>
                <strong>Nom :</strong> {user.nom}
              </p>
            </div>
            <div className="flex items-center gap-3">
              <Mail className="text-green-500" size={18} />
              <p>
                <strong>Email :</strong> {user.email}
              </p>
            </div>
            <div className="flex items-center gap-3">
              <Settings className="text-purple-500" size={18} />
              <p>
                <strong>Poste :</strong> {user.poste}
              </p>
            </div>
            <div className="flex items-center gap-3">
              <Calendar className="text-amber-500" size={18} />
              <p>
                <strong>Membre depuis :</strong> {user.dateInscription}
              </p>
            </div>

            {/* Bouton modifier (prochaine étape) */}
            <div className="pt-3">
              <Button
                variant="default"
                className="bg-blue-600 hover:bg-blue-700 text-white"
                onClick={() => router.push("/account/edit")}
              >
                Modifier le profil
              </Button>
            </div>
          </CardContent>
        </Card>
      )}
    </motion.div>
  );
}
