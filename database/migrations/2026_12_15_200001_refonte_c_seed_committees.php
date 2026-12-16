<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Refonte C (#49) : données initiales des comités.
 *
 * Recopie les membres affichés sur les pages historiques web/administration/{redaction,gestion,scientifique}
 * dans `committees` / `committee_members`, UNIQUEMENT si les deux tables sont vides (idempotent).
 * Aucune suppression : les anciennes pages ne sont pas touchées. Les numéros de téléphone affichés
 * sur la page de rédaction ne sont pas recopiés (pas de colonne dédiée).
 * Colonnes des lignes : [nom, titre, fonction, institution].
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('committees') || ! Schema::hasTable('committee_members')) {
            return;
        }
        if (DB::table('committees')->exists() || DB::table('committee_members')->exists()) {
            return;
        }

        $now = now();
        $committees = [
            'redaction' => ['Comité de rédaction', $this->redaction()],
            'gestion' => ['Comité de gestion', $this->gestion()],
            'scientifique' => ['Comité scientifique et de lecture', $this->scientifique()],
        ];

        $position = 0;
        foreach ($committees as $key => [$name, $members]) {
            $id = DB::table('committees')->insertGetId([
                'key' => $key, 'name' => $name, 'description' => null, 'position' => ++$position,
                'created_at' => $now, 'updated_at' => $now,
            ]);
            foreach ($members as $i => [$memberName, $title, $function, $institution]) {
                DB::table('committee_members')->insert([
                    'committee_id' => $id, 'name' => $memberName, 'title' => $title, 'function' => $function,
                    'institution' => $institution, 'position' => $i + 1,
                    'created_at' => $now, 'updated_at' => $now,
                ]);
            }
        }
    }

    /** Données initiales : rien à défaire (pas de suppression de données). */
    public function down(): void
    {
    }

    private function redaction(): array
    {
        return [
            ['KANTCHOA Laré', 'Professeur', 'Directeur scientifique', 'UK'],
            ['KPATCHA Komi', 'Docteur', 'Directeur publication', 'UK | Maître de Conférences'],
            ['BAKPA Mimboabe', 'Docteur', 'Rédacteur en chef', 'UK | Maître de Conférences'],
            ['AWIZOBA Essobozouwè', 'Docteur', 'Secrétaire', 'UK'],
            ['HALOUBIYOU Assolissim', 'Docteur', 'Secrétaire', 'UK'],
            ['TCHENDO Yao', 'Docteur', 'Secrétaire', 'UK'],
            ['TAKOUGNADI Yoma', 'Docteur', 'Secrétaire', 'UK'],
            ['GAWA Djahéma', 'Docteur', 'Secrétaire', 'UK'],
            ['AGNALA Essoron', 'Docteur', 'Secrétaire', 'UK | secrétaire principal de la FLESH'],
        ];
    }

    private function gestion(): array
    {
        return [
            ['KADOUZA Padabô', 'Professeur', 'Doyen de la FLESH', null],
            ['KASSAN Balaïbaou', 'Docteur', 'Directrice du Laboratoire', 'Maître de Conférences'],
            ['ADOKI Kemealo', 'Docteur', 'Rapporteur du Laboratoire', 'Maître-Assistante'],
            ['TAKAO Mawaya', 'Docteur', 'membre du Laboratoire', 'Maître de Conférences'],
            ['KAMMANPOAL', 'Docteur', 'membre du Laboratoire', 'Maître de Conférences'],
            ['BILAO', 'Mme', 'comptable de la FLESH UK', 'comptable de la FLESH'],
            ['ADI Tchilabalo', 'Docteur', 'membre du Laboratoire', 'Maître de Conférences'],
        ];
    }

    private function scientifique(): array
    {
        return [
            ['Kossi Antoine AFELI', null, 'Prof. titulaire', 'Université de Lomé, Togo'],
            ['Komla Messan NUBUKPO', null, 'Prof. titulaire', 'Université de Lomé, Togo'],
            ['Kokou Essodina PERE-KEWEZIMA', null, 'Prof. titulaire', 'Université de Lomé, Togo'],
            ['Alou KEITA', null, 'Prof. titulaire', 'Université de Ouagadougou'],
            ['Bernard KABORE', null, 'Prof. titulaire', 'Université de Ouagadougou'],
            ['Laré KANTCHOA', null, 'Prof. titulaire', 'Université de Kara, Togo'],
            ['Coffi SAMBIENI', null, 'Prof. titulaire', 'Université d’Abomey-Calavi'],
            ['Akayaou Méterwa OURSO', null, 'Prof. titulaire', 'Université de Lomé, Togo'],
            ['Komlan E. ESSIZEWA', null, 'Prof. titulaire', 'Université de Lomé, Togo'],
            ['Minlipe M. GANGUE', null, 'Prof. titulaire', 'Université de Lomé, Togo'],
            ['Améyo S. AWUKU', null, 'Prof. titulaire', 'Université de Lomé, Togo'],
            ['Léa Marie-Laurence N’GORAN', null, 'Professeure Titulaire', 'Université Alassane Ouattara, Côte d’Ivoire'],
            ['Tchaa PALI', null, 'Prof. titulaire', 'Université de Kara, Togo'],
            ['Gratien Gualbert ATINDOGE', null, 'Prof. titulaire', 'Université de Buea, Cameroun'],
            ['Abou NAPON', null, 'Prof. titulaire', 'Université de Ouagadougou, Burkina Faso'],
            ['Boussanlègue TCHABLE', null, 'Prof. titulaire', 'Université de Kara, Togo'],
            ['Larry AMIN', null, 'Prof. titulaire', 'Université de Kara, Togo'],
            ['Gregory SIMIRE', null, 'Prof. titulaire', 'Université de Lagos, Nigéria'],
            ['Ataféi PEWISSI', null, 'Prof. titulaire', 'Université de Lomé, Togo'],
            ['Kodjo AFAGLA', null, 'Prof. titulaire', 'Université de Lomé, Togo'],
            ['Musanji N’GALASSO-MWATHA', null, 'Prof. titulaire', 'Université Michel de Montaigne, Bordeaux 3'],
            ['Akoété AMOUZOU', null, 'Prof. titulaire', 'Université de Kara, Togo'],
            ['Flavien GBETO', null, 'Prof. titulaire', 'Université d’Abomey-Calavi, Bénin'],
            ['Martin GBENOUGAN', null, 'Prof. titulaire', 'Université de Lomé, Togo'],
            ['Charles Atiyihwe AWESSO', null, 'Prof. titulaire', 'Université de Lomé, Togo'],
            ['Bernard KABORE', null, 'Prof. titulaire', 'Université de Koudougou, Burkina Faso'],
            ['Koutchoukalo TCHASSIM', null, 'Prof. titulaire', 'Université de Lomé, Togo'],
            ['Kossi TITRIKOU', null, 'Prof. titulaire', 'Université de Lomé, Togo'],
            ['Didier AMELA', null, 'Prof. titulaire', 'Université de Lomé, Togo'],
            ['Kouméalo ANATE', null, 'Prof. titulaire', 'Université de Lomé, Togo'],
            ['Balaïbaou KASSAN', null, 'Maître de conférences', 'Université de Kara, Togo'],
            ['Komi KPATCHA', null, 'Maître de conférences', 'Université de Kara, Togo'],
            ['Mimboabe BAKPA', null, 'Maître de conférences', 'Université de Kara, Togo'],
            ['Palakyém MOUZOU', null, 'Maître de conférences', 'Université de Kara, Togo'],
            ['Bawa KAMMANPOAL', null, 'Maître de conférences', 'Université de Kara, Togo'],
            ['Baguissoga SATRA', null, 'Maître de conférences', 'Université de Kara, Togo'],
            ['Yentougle MOUTORE', null, 'Maître de conférences', 'Université de Kara, Togo'],
            ['Essohouna TANANG', null, 'Maître de conférences', 'Université de Kara, Togo'],
            ['Tchilabalo ADI', null, 'Maître de conférences', 'Université de Kara, Togo'],
            ['Kodjo Biava KLUTSE', null, 'Maître de conférences', 'Université de Kara, Togo'],
            ['Panaewazibiou DADJA-TIOU', null, 'Maître de conférences', 'Université de Kara, Togo'],
            ['Kpatcha Essobozou AWESSO', null, 'Maître de conférences', 'Université de Kara, Togo'],
            ['Kokou AZAMEDE', null, 'Maître de conférences', 'Université de Lomé, Togo'],
            ['Koffi M. L. MOLLEY', null, 'Maître de conférences', 'Université de Lomé, Togo'],
            ['Charles Dossou LIGAN', null, 'Maître de conférences', 'Université d’Abomey-Calavi, Bénin'],
            ['Idrissou ZIME YERIMA', null, 'Maître de conférences', 'Université d’Abomey-Calavi, Bénin'],
            ['Gbandi ADOUNA', null, 'Maître de conférences', 'Université de Lomé, Togo'],
            ['Mawaya TAKAO', null, 'Maître de conférences', 'Université de Lomé, Togo'],
            ['Gnabana PIDABI', null, 'Maître de conférences', 'Université de Lomé, Togo'],
        ];
    }
};
