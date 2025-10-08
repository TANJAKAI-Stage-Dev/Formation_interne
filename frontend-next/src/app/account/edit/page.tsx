"use client";

import { useRouter } from "next/navigation";
import { useState } from "react";
import { motion } from "framer-motion";
import { Button } from "@/components/ui/button";
import { Card, CardHeader, CardContent, CardTitle } from "@/components/ui/card";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { ArrowLeft, User, Mail, Settings, Upload } from "lucide-react";

export default function EditAccountPage() {
  const router = useRouter();
  const [user, setUser] = useState({
    nom: "Andria Lori",
    email: "andrialori47@mail.com",
    poste: "Développeur Frontend",
    image: "/file.svg",
  });

  const handleSubmit = (e: React.FormEvent) => {
    e.preventDefault();
    alert("Profil mis à jour avec succès ✨");
    router.push("/account");
  };

  return (
    <motion.div
      className="p-6 min-h-screen bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100"
      initial={{ opacity: 0 }}
      animate={{ opacity: 1 }}
      transition={{ duration: 0.3 }}
    >
      {/* HEADER */}
      <div className="flex items-center gap-3 mb-6">
        <Button
          onClick={() => router.push("/account")}
          variant="outline"
          className="flex items-center gap-2 bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 transition"
        >
          <ArrowLeft size={16} />
          Retour
        </Button>
        <div className="flex items-center gap-2">
          <User className="text-blue-500" size={22} />
          <h1 className="text-2xl font-bold">Modifier le profil</h1>
        </div>
      </div>

      {/* FORMULAIRE */}
      <Card className="max-w-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 shadow-sm hover:shadow-md transition">
        <CardHeader>
          <CardTitle>Informations du profil</CardTitle>
        </CardHeader>
        <CardContent>
          <form onSubmit={handleSubmit} className="space-y-5">
            {/* Photo de profil */}
            <div className="flex flex-col items-center gap-3">
              <img
                src={user.image}
                alt="Avatar"
                className="w-20 h-20 rounded-full border border-slate-300 dark:border-slate-600 object-cover"
              />
              <Button
                variant="secondary"
                type="button"
                className="flex items-center gap-2"
                onClick={() => alert("Téléchargement à venir 📸")}
              >
                <Upload size={16} />
                Changer la photo
              </Button>
            </div>

            {/* Nom */}
            <div>
              <Label htmlFor="nom" className="text-sm font-medium">
                Nom complet
              </Label>
              <Input
                id="nom"
                value={user.nom}
                onChange={(e) => setUser({ ...user, nom: e.target.value })}
                className="mt-1 bg-slate-100 dark:bg-slate-800 border-none focus:ring-2 focus:ring-blue-500"
              />
            </div>

            {/* Email */}
            <div>
              <Label htmlFor="email" className="text-sm font-medium">
                Adresse email
              </Label>
              <Input
                id="email"
                type="email"
                value={user.email}
                onChange={(e) => setUser({ ...user, email: e.target.value })}
                className="mt-1 bg-slate-100 dark:bg-slate-800 border-none focus:ring-2 focus:ring-blue-500"
              />
            </div>

            {/* Poste */}
            <div>
              <Label htmlFor="poste" className="text-sm font-medium">
                Poste occupé
              </Label>
              <Input
                id="poste"
                value={user.poste}
                onChange={(e) => setUser({ ...user, poste: e.target.value })}
                className="mt-1 bg-slate-100 dark:bg-slate-800 border-none focus:ring-2 focus:ring-blue-500"
              />
            </div>

            {/* Bouton enregistrer */}
            <div className="pt-4">
              <Button
                type="submit"
                className="bg-blue-600 hover:bg-blue-700 text-white w-full"
              >
                Enregistrer les modifications
              </Button>
            </div>
          </form>
        </CardContent>
      </Card>
    </motion.div>
  );
}
