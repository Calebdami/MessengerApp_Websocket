<?php

namespace Database\Seeders;

use App\Models\Conversation;
use App\Models\Message;
use App\Models\MessageReaction;
use App\Models\MessageRead;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class CalebMessengerSeeder extends Seeder
{
    public function run(): void
    {
        $caleb = User::firstOrCreate(
            ['email' => 'calebdamikpanou@gmail.com'],
            [
                'name'              => 'Caleb Kpanou',
                'username'          => 'calebkpanou',
                'email_verified_at' => now(),
                'password'          => Hash::make('password'),
                'bio'               => 'Développeur Full-Stack Laravel & Vue.js',
                'status'            => 'online',
                'last_seen_at'      => now(),
            ]
        );

        $contactsData = [
            ['name' => 'Sarah Mensah',     'username' => 'sarah.mensah',   'email' => 'sarah.mensah@example.com',   'status' => 'online',  'bio' => 'Product Designer UI/UX'],
            ['name' => 'Marc Kouassi',     'username' => 'marc.kouassi',   'email' => 'marc.kouassi@example.com',   'status' => 'online',  'bio' => 'Backend Engineer Laravel'],
            ['name' => 'Aïcha Diallo',     'username' => 'aicha.diallo',   'email' => 'aicha.diallo@example.com',   'status' => 'offline', 'bio' => 'Chef de projet digital'],
            ['name' => 'Lucas Bernard',    'username' => 'lucas.bernard',  'email' => 'lucas.bernard@example.com',  'status' => 'online',  'bio' => 'DevOps & Cloud'],
            ['name' => 'Nadia Benali',     'username' => 'nadia.benali',   'email' => 'nadia.benali@example.com',   'status' => 'offline', 'bio' => 'QA & Automatisation'],
            ['name' => 'Koffi Adébayor',   'username' => 'koffi.adebayor', 'email' => 'koffi.adebayor@example.com', 'status' => 'online',  'bio' => 'Développeur Mobile Flutter'],
            ['name' => 'Chloé Martin',     'username' => 'chloe.martin',   'email' => 'chloe.martin@example.com',   'status' => 'offline', 'bio' => 'Marketing & Communication'],
            ['name' => 'Yannick Togo',     'username' => 'yannick.togo',   'email' => 'yannick.togo@example.com',   'status' => 'online',  'bio' => 'Architecte Logiciel'],
            ['name' => 'Fatou Ndiaye',     'username' => 'fatou.ndiaye',   'email' => 'fatou.ndiaye@example.com',   'status' => 'offline', 'bio' => 'Data Analyst'],
            ['name' => 'Thomas Lefèvre',   'username' => 'thomas.lefevre', 'email' => 'thomas.lefevre@example.com', 'status' => 'offline', 'bio' => 'Frontend Vue & Tailwind'],
            ['name' => 'Grace Houndjo',    'username' => 'grace.houndjo',  'email' => 'grace.houndjo@example.com',  'status' => 'online',  'bio' => 'Consultante Cybersécurité'],
            ['name' => 'Ibrahim Traoré',   'username' => 'ibrahim.traore', 'email' => 'ibrahim.traore@example.com', 'status' => 'offline', 'bio' => 'Scrum Master'],
            ['name' => 'Élodie Garnier',   'username' => 'elodie.garnier', 'email' => 'elodie.garnier@example.com', 'status' => 'online',  'bio' => 'UX Researcher'],
            ['name' => 'Junior Akakpo',    'username' => 'junior.akakpo',  'email' => 'junior.akakpo@example.com',  'status' => 'offline', 'bio' => 'Développeur Node.js'],
            ['name' => 'Mireille Dossou',  'username' => 'mireille.dossou','email' => 'mireille.dossou@example.com','status' => 'online',  'bio' => 'Business Analyst'],
        ];

        $contacts = [];
        foreach ($contactsData as $idx => $data) {
            $contacts[$data['email']] = User::firstOrCreate(
                ['email' => $data['email']],
                [
                    'name'              => $data['name'],
                    'username'          => $data['username'],
                    'email_verified_at' => now(),
                    'password'          => Hash::make('password'),
                    'bio'               => $data['bio'],
                    'status'            => $data['status'],
                    'last_seen_at'      => $data['status'] === 'online' ? now() : now()->subMinutes(15 + $idx * 23),
                ]
            );
        }

        // 1) Discussion vedette avec Sarah Mensah : textes, images, fichiers, audio, réactions, statuts de lecture
        $sarah = $contacts['sarah.mensah@example.com'];
        $featuredConv = $this->findOrCreateDirectConversation($caleb, $sarah, pinned: true);
        if ($featuredConv->messages()->count() === 0) {
            $this->seedFeaturedMediaConversation($featuredConv, $caleb, $sarah);
        }

        // 2) 14 autres discussions directes réalistes
        $directThreads = [
            [
                'email' => 'marc.kouassi@example.com',
                'unread' => 2,
                'minutes_ago' => 12,
                'messages' => [
                    ['from' => 'caleb', 'text' => 'Salut Marc, tu as pu tester le serveur Reverb en local ?'],
                    ['from' => 'other', 'text' => 'Oui ! Les canaux privés répondent super vite maintenant.'],
                    ['from' => 'other', 'text' => 'J’ai aussi vérifié les accusés de réception, c’est nickel.'],
                ],
            ],
            [
                'email' => 'aicha.diallo@example.com',
                'unread' => 1,
                'minutes_ago' => 28,
                'messages' => [
                    ['from' => 'other', 'text' => 'Bonjour Caleb ! On fait le point démo à 16h ?'],
                    ['from' => 'caleb', 'text' => 'Parfait pour 16h, je prépare l’environnement.'],
                    ['from' => 'other', 'text' => 'Super, merci beaucoup !'],
                ],
            ],
            [
                'email' => 'lucas.bernard@example.com',
                'unread' => 0,
                'minutes_ago' => 45,
                'messages' => [
                    ['from' => 'caleb', 'text' => 'Tu peux me partager le docker-compose mis à jour ?'],
                    ['from' => 'other', 'text' => 'Je viens de le pousser sur la branche principale.'],
                    ['from' => 'caleb', 'text' => 'Bien reçu, je pull ça tout de suite 👍'],
                ],
            ],
            [
                'email' => 'nadia.benali@example.com',
                'unread' => 3,
                'minutes_ago' => 75,
                'messages' => [
                    ['from' => 'other', 'text' => 'Hello Caleb, j’ai terminé la passe QA sur le chat.'],
                    ['from' => 'other', 'text' => 'Le temps réel sur la toute première conversation fonctionne sans rafraîchir.'],
                    ['from' => 'other', 'text' => 'Dis-moi quand je peux valider le ticket.'],
                ],
            ],
            [
                'email' => 'koffi.adebayor@example.com',
                'unread' => 0,
                'minutes_ago' => 130,
                'messages' => [
                    ['from' => 'other', 'text' => 'Frérot, on déjeune ensemble demain midi ?'],
                    ['from' => 'caleb', 'text' => 'Carrément ! Vers 12h30 comme d’habitude.'],
                ],
            ],
            [
                'email' => 'chloe.martin@example.com',
                'unread' => 0,
                'minutes_ago' => 210,
                'messages' => [
                    ['from' => 'other', 'text' => 'Tu aurais deux minutes pour relire la présentation produit ?'],
                    ['from' => 'caleb', 'text' => 'Oui, envoie-moi le lien ou le PDF ici !'],
                    ['from' => 'other', 'text' => 'Je te prépare la version finale dans la soirée.'],
                ],
            ],
            [
                'email' => 'yannick.togo@example.com',
                'unread' => 1,
                'minutes_ago' => 320,
                'messages' => [
                    ['from' => 'caleb', 'text' => 'Tu préfères qu’on garde le stockage local ou Supabase en dev ?'],
                    ['from' => 'other', 'text' => 'Stockage local par défaut en dev, et Supabase dès que les clés sont renseignées.'],
                ],
            ],
            [
                'email' => 'fatou.ndiaye@example.com',
                'unread' => 0,
                'minutes_ago' => 480,
                'messages' => [
                    ['from' => 'other', 'text' => 'Merci pour les stats d’utilisation d’hier !'],
                    ['from' => 'caleb', 'text' => 'Avec plaisir Fatou !'],
                ],
            ],
            [
                'email' => 'thomas.lefevre@example.com',
                'unread' => 0,
                'minutes_ago' => 720,
                'messages' => [
                    ['from' => 'caleb', 'text' => 'Sympa le nouveau thème sombre sur Messenger !'],
                    ['from' => 'other', 'text' => 'Merci ! Les bulles et les icônes doubles ressortent bien dessus.'],
                ],
            ],
            [
                'email' => 'grace.houndjo@example.com',
                'unread' => 0,
                'minutes_ago' => 1100,
                'messages' => [
                    ['from' => 'other', 'text' => 'Pense bien à vérifier les permissions des canaux privés dans channels.php.'],
                    ['from' => 'caleb', 'text' => 'C’est déjà vérifié : seuls les participants de la conversation y ont accès.'],
                ],
            ],
            [
                'email' => 'ibrahim.traore@example.com',
                'unread' => 2,
                'minutes_ago' => 1500,
                'messages' => [
                    ['from' => 'other', 'text' => 'N’oublie pas la rétrospective de sprint vendredi matin.'],
                    ['from' => 'other', 'text' => 'On fera un tour de table rapide à 9h30.'],
                ],
            ],
            [
                'email' => 'elodie.garnier@example.com',
                'unread' => 0,
                'minutes_ago' => 2100,
                'messages' => [
                    ['from' => 'other', 'text' => 'Les retours utilisateurs sur les notifications temps réel sont excellents !'],
                    ['from' => 'caleb', 'text' => 'Génial, on continue sur cette lancée 🚀'],
                ],
            ],
            [
                'email' => 'junior.akakpo@example.com',
                'unread' => 0,
                'minutes_ago' => 2900,
                'messages' => [
                    ['from' => 'caleb', 'text' => 'Tu as regardé le repo MessengerApp_Websocket ?'],
                    ['from' => 'other', 'text' => 'Oui, très propre la structure Inertia + Pinia + Reverb !'],
                ],
            ],
            [
                'email' => 'mireille.dossou@example.com',
                'unread' => 1,
                'minutes_ago' => 3600,
                'messages' => [
                    ['from' => 'other', 'text' => 'Bonsoir Caleb, tu es dispo demain pour valider les maquettes ?'],
                ],
            ],
        ];

        foreach ($directThreads as $thread) {
            $other = $contacts[$thread['email']];
            $conv = $this->findOrCreateDirectConversation($caleb, $other);
            if ($conv->messages()->count() === 0) {
                $this->seedSimpleMessages(
                    $conv,
                    $caleb,
                    $other,
                    $thread['messages'],
                    $thread['minutes_ago'],
                    $thread['unread']
                );
            }
        }

        // 3) 3 discussions de groupe pour enrichir la liste (> 15 discussions au total)
        $groups = [
            [
                'name'        => 'Projet Messenger 🚀',
                'description' => 'Coordination technique Laravel, Vue & WebSocket Reverb',
                'members'     => [$sarah, $contacts['marc.kouassi@example.com'], $contacts['lucas.bernard@example.com'], $contacts['yannick.togo@example.com']],
                'minutes_ago' => 18,
                'unread'      => 1,
                'messages'    => [
                    ['sender' => $contacts['marc.kouassi@example.com'], 'text' => 'Tout le monde est prêt pour le test de charge WebSocket ?'],
                    ['sender' => $caleb, 'text' => 'Yes ! Les accusés de réception ✓✓ fonctionnent bien en temps réel.'],
                    ['sender' => $sarah, 'text' => 'Je vous partage les dernières captures juste après !'],
                ],
            ],
            [
                'name'        => 'Équipe Design & Produit',
                'description' => 'Maquettes UI, parcours utilisateur et retours',
                'members'     => [$sarah, $contacts['aicha.diallo@example.com'], $contacts['elodie.garnier@example.com']],
                'minutes_ago' => 180,
                'unread'      => 0,
                'messages'    => [
                    ['sender' => $contacts['aicha.diallo@example.com'], 'text' => 'Nouveau sprint validé avec toute l’équipe.'],
                    ['sender' => $caleb, 'text' => 'Top, on suit le planning !'],
                ],
            ],
            [
                'name'        => 'Veille Tech Laravel & Vue',
                'description' => 'Partage d’astuces, packages et bonnes pratiques',
                'members'     => [$contacts['thomas.lefevre@example.com'], $contacts['junior.akakpo@example.com'], $contacts['grace.houndjo@example.com']],
                'minutes_ago' => 950,
                'unread'      => 0,
                'messages'    => [
                    ['sender' => $contacts['thomas.lefevre@example.com'], 'text' => 'Laravel Reverb est vraiment simple à configurer avec Echo.'],
                    ['sender' => $caleb, 'text' => 'Clairement, et les canaux privés sont natifs.'],
                ],
            ],
        ];

        foreach ($groups as $g) {
            $conv = Conversation::where('type', 'group')
                ->where('name', $g['name'])
                ->whereHas('participants', fn($q) => $q->where('user_id', $caleb->id))
                ->first();

            if (!$conv) {
                $conv = Conversation::create([
                    'type'        => 'group',
                    'name'        => $g['name'],
                    'description' => $g['description'],
                    'created_by'  => $caleb->id,
                ]);

                $attach = [$caleb->id => ['role' => 'admin']];
                foreach ($g['members'] as $member) {
                    $attach[$member->id] = ['role' => 'member'];
                }
                $conv->participants()->attach($attach);
            }

            if ($conv->messages()->count() === 0) {
                $baseTime = now()->subMinutes($g['minutes_ago'] + count($g['messages']) * 5);
                $lastTime = $baseTime;
                $total = count($g['messages']);

                foreach ($g['messages'] as $idx => $item) {
                    $msgTime = $baseTime->copy()->addMinutes($idx * 5);
                    $lastTime = $msgTime;
                    $msg = new Message([
                        'conversation_id' => $conv->id,
                        'sender_id'       => $item['sender']->id,
                        'type'            => 'text',
                        'content'         => $item['text'],
                        'delivered_at'    => $msgTime->copy()->addSeconds(5),
                    ]);
                    $msg->created_at = $msgTime;
                    $msg->updated_at = $msgTime;
                    $msg->save();

                    $isUnread = $g['unread'] > 0 && $idx >= ($total - $g['unread']);
                    if (!$isUnread && $item['sender']->id !== $caleb->id) {
                        MessageRead::firstOrCreate(
                            ['message_id' => $msg->id, 'user_id' => $caleb->id],
                            ['read_at' => $msgTime->copy()->addSeconds(20)]
                        );
                    }
                }

                $conv->update(['last_message_at' => $lastTime]);
                if ($g['unread'] === 0) {
                    $conv->participants()->updateExistingPivot($caleb->id, ['last_read_at' => $lastTime]);
                }
            }
        }
    }

    private function findOrCreateDirectConversation(User $caleb, User $other, bool $pinned = false): Conversation
    {
        $existing = Conversation::where('type', 'direct')
            ->whereHas('participants', fn($q) => $q->where('user_id', $caleb->id))
            ->whereHas('participants', fn($q) => $q->where('user_id', $other->id))
            ->first();

        if ($existing) {
            return $existing;
        }

        $conv = Conversation::create([
            'type'       => 'direct',
            'created_by' => $caleb->id,
        ]);

        $conv->participants()->attach([
            $caleb->id => ['role' => 'admin', 'is_pinned' => $pinned],
            $other->id => ['role' => 'member', 'is_pinned' => false],
        ]);

        return $conv;
    }

    private function seedSimpleMessages(
        Conversation $conv,
        User $caleb,
        User $other,
        array $items,
        int $latestMinutesAgo,
        int $unreadCount
    ): void {
        $total = count($items);
        $startTime = now()->subMinutes($latestMinutesAgo + ($total - 1) * 4);
        $lastTime = $startTime;
        $lastReadTime = null;

        foreach ($items as $idx => $item) {
            $sender = $item['from'] === 'caleb' ? $caleb : $other;
            $receiver = $item['from'] === 'caleb' ? $other : $caleb;
            $msgTime = $startTime->copy()->addMinutes($idx * 4);
            $lastTime = $msgTime;

            $isUnreadForCaleb = $unreadCount > 0 && $idx >= ($total - $unreadCount) && $sender->id !== $caleb->id;

            $msg = new Message([
                'conversation_id' => $conv->id,
                'sender_id'       => $sender->id,
                'type'            => 'text',
                'content'         => $item['text'],
                'delivered_at'    => $msgTime->copy()->addSeconds(4),
            ]);
            $msg->created_at = $msgTime;
            $msg->updated_at = $msgTime;
            $msg->save();

            if (!$isUnreadForCaleb) {
                MessageRead::firstOrCreate(
                    ['message_id' => $msg->id, 'user_id' => $receiver->id],
                    ['read_at' => $msgTime->copy()->addSeconds(18)]
                );
                $lastReadTime = $msgTime->copy()->addSeconds(18);
            }
        }

        $conv->update(['last_message_at' => $lastTime]);
        if ($lastReadTime) {
            $conv->participants()->updateExistingPivot($caleb->id, ['last_read_at' => $lastReadTime]);
        }
        $conv->participants()->updateExistingPivot($other->id, ['last_read_at' => $lastTime]);
    }

    private function seedFeaturedMediaConversation(Conversation $conv, User $caleb, User $sarah): void
    {
        $assets = $this->ensureSeedMediaAssets();
        $base = now()->subMinutes(160);

        $timeline = [
            [
                'sender' => $sarah,
                'offset' => 0,
                'type'   => 'text',
                'content'=> 'Coucou Caleb ! Je t’envoie les maquettes, les docs du projet et un vocal pour la réunion d’aujourd’hui.',
                'read'   => true,
                'react'  => [$caleb->id => '❤️'],
            ],
            [
                'sender'   => $sarah,
                'offset'   => 6,
                'type'     => 'image',
                'content'  => $assets['ui_image']['path'],
                'file_name'=> 'maquette-chat-ui.png',
                'file_size'=> $assets['ui_image']['size'],
                'file_mime'=> 'image/png',
                'metadata' => ['width' => 800, 'height' => 480],
                'read'     => true,
            ],
            [
                'sender' => $caleb,
                'offset' => 12,
                'type'   => 'text',
                'content'=> 'Wow, le design de l’interface est super propre ! J’aime beaucoup le contraste.',
                'read'   => true,
                'react'  => [$sarah->id => '👍'],
            ],
            [
                'sender'   => $sarah,
                'offset'   => 18,
                'type'     => 'file',
                'content'  => $assets['pdf']['path'],
                'file_name'=> 'Cahier_des_charges_Messenger.pdf',
                'file_size'=> $assets['pdf']['size'],
                'file_mime'=> 'application/pdf',
                'read'     => true,
            ],
            [
                'sender'   => $caleb,
                'offset'   => 25,
                'type'     => 'image',
                'content'  => $assets['arch_image']['path'],
                'file_name'=> 'architecture-reverb-websocket.png',
                'file_size'=> $assets['arch_image']['size'],
                'file_mime'=> 'image/png',
                'metadata' => ['width' => 800, 'height' => 480],
                'read'     => true,
                'react'    => [$sarah->id => '🔥'],
            ],
            [
                'sender'   => $caleb,
                'offset'   => 32,
                'type'     => 'file',
                'content'  => $assets['csv']['path'],
                'file_name'=> 'planning_sprint_messenger.csv',
                'file_size'=> $assets['csv']['size'],
                'file_mime'=> 'text/csv',
                'read'     => true,
            ],
            [
                'sender'   => $sarah,
                'offset'   => 45,
                'type'     => 'audio',
                'content'  => $assets['audio']['path'],
                'file_name'=> 'note-vocale-sarah.wav',
                'file_size'=> $assets['audio']['size'],
                'file_mime'=> 'audio/wav',
                'duration' => 2,
                'read'     => true,
            ],
            [
                'sender'   => $sarah,
                'offset'   => 58,
                'type'     => 'image',
                'content'  => $assets['photo_image']['path'],
                'file_name'=> 'atelier-equipe-produit.png',
                'file_size'=> $assets['photo_image']['size'],
                'file_mime'=> 'image/png',
                'metadata' => ['width' => 800, 'height' => 480],
                'read'     => true,
            ],
            [
                'sender'   => $caleb,
                'offset'   => 70,
                'type'     => 'file',
                'content'  => $assets['notes']['path'],
                'file_name'=> 'notes_reunion_websocket.txt',
                'file_size'=> $assets['notes']['size'],
                'file_mime'=> 'text/plain',
                'delivered'=> true,
                'read'     => false,
            ],
            [
                'sender'   => $caleb,
                'offset'   => 75,
                'type'     => 'text',
                'content'  => 'Je t’ai aussi déposé le compte-rendu complet, dis-moi dès que tu as pu le consulter !',
                'delivered'=> false,
                'read'     => false,
            ],
        ];

        $previousMessage = null;
        $lastTime = $base;

        foreach ($timeline as $idx => $entry) {
            $msgTime = $base->copy()->addMinutes($entry['offset']);
            $lastTime = $msgTime;
            $isDelivered = $entry['delivered'] ?? true;
            $isRead = $entry['read'] ?? false;

            $msg = new Message([
                'conversation_id' => $conv->id,
                'sender_id'       => $entry['sender']->id,
                'reply_to_id'     => $idx === 2 && $previousMessage ? $previousMessage->id : null,
                'type'            => $entry['type'],
                'content'         => $entry['content'],
                'file_name'       => $entry['file_name'] ?? null,
                'file_size'       => $entry['file_size'] ?? null,
                'file_mime'       => $entry['file_mime'] ?? null,
                'duration'        => $entry['duration'] ?? null,
                'metadata'        => $entry['metadata'] ?? null,
                'delivered_at'    => ($isDelivered || $isRead) ? $msgTime->copy()->addSeconds(5) : null,
            ]);
            $msg->created_at = $msgTime;
            $msg->updated_at = $msgTime;
            $msg->save();

            if ($isRead) {
                $readerId = $entry['sender']->id === $caleb->id ? $sarah->id : $caleb->id;
                MessageRead::firstOrCreate(
                    ['message_id' => $msg->id, 'user_id' => $readerId],
                    ['read_at' => $msgTime->copy()->addSeconds(25)]
                );
            }

            if (!empty($entry['react'])) {
                foreach ($entry['react'] as $userId => $emoji) {
                    MessageReaction::firstOrCreate([
                        'message_id' => $msg->id,
                        'user_id'    => $userId,
                        'emoji'      => $emoji,
                    ]);
                }
            }

            $previousMessage = $msg;
        }

        $conv->update(['last_message_at' => $lastTime]);
        $conv->participants()->updateExistingPivot($caleb->id, ['last_read_at' => $lastTime, 'is_pinned' => true]);
        $conv->participants()->updateExistingPivot($sarah->id, ['last_read_at' => $base->copy()->addMinutes(60)]);
    }

    private function ensureSeedMediaAssets(): array
    {
        $disk = Storage::disk('public');

        $uiPath = 'seed/images/maquette-chat-ui.png';
        if (!$disk->exists($uiPath)) {
            $disk->put($uiPath, $this->generatePngBanner('Messenger UI - Maquette v2', [79, 70, 229], [14, 165, 233]));
        }

        $archPath = 'seed/images/architecture-reverb-websocket.png';
        if (!$disk->exists($archPath)) {
            $disk->put($archPath, $this->generatePngBanner('Laravel Reverb + Echo Architecture', [16, 185, 129], [59, 130, 246]));
        }

        $photoPath = 'seed/images/atelier-equipe-produit.png';
        if (!$disk->exists($photoPath)) {
            $disk->put($photoPath, $this->generatePngBanner('Atelier Equipe Produit - Sprint 4', [236, 72, 153], [139, 92, 246]));
        }

        $pdfPath = 'seed/files/cahier-des-charges-messenger.pdf';
        if (!$disk->exists($pdfPath)) {
            $disk->put($pdfPath, $this->generateMinimalPdf('Cahier des charges - Messenger App WebSocket (Caleb & Sarah)'));
        }

        $csvPath = 'seed/files/planning-sprint-messenger.csv';
        if (!$disk->exists($csvPath)) {
            $csv = "Tache,Responsable,Statut,Priorite\n"
                . "WebSocket premiere conversation,Caleb,Termine,Haute\n"
                . "Accuses reception doubles traits bleus,Caleb,Termine,Haute\n"
                . "Envoi fichiers et medias,Caleb,Termine,Haute\n"
                . "Validation UI/UX,Sarah,En cours,Moyenne\n";
            $disk->put($csvPath, $csv);
        }

        $notesPath = 'seed/files/notes-reunion-websocket.txt';
        if (!$disk->exists($notesPath)) {
            $notes = "Compte-rendu reunion MessengerApp_Websocket\n"
                . "=========================================\n"
                . "- Diffusion temps reel sur notifications.{id} et conversation.{id}\n"
                . "- Accuses de reception : Envoyee (1 trait), Recue (2 traits gris), Lue (2 traits bleus)\n"
                . "- Stockage media local public/storage fonctionnel avec fallback automatique\n";
            $disk->put($notesPath, $notes);
        }

        $audioPath = 'seed/audios/note-vocale-sarah.wav';
        if (!$disk->exists($audioPath)) {
            $disk->put($audioPath, $this->generateSineWav(2, 440.0));
        }

        return [
            'ui_image'    => ['path' => $uiPath,    'size' => $disk->size($uiPath)],
            'arch_image'  => ['path' => $archPath,  'size' => $disk->size($archPath)],
            'photo_image' => ['path' => $photoPath, 'size' => $disk->size($photoPath)],
            'pdf'         => ['path' => $pdfPath,   'size' => $disk->size($pdfPath)],
            'csv'         => ['path' => $csvPath,   'size' => $disk->size($csvPath)],
            'notes'       => ['path' => $notesPath, 'size' => $disk->size($notesPath)],
            'audio'       => ['path' => $audioPath, 'size' => $disk->size($audioPath)],
        ];
    }

    private function generatePngBanner(string $title, array $rgbStart, array $rgbEnd): string
    {
        $w = 800;
        $h = 480;
        $im = imagecreatetruecolor($w, $h);

        for ($y = 0; $y < $h; $y++) {
            $t = $y / ($h - 1);
            $r = (int) round($rgbStart[0] + ($rgbEnd[0] - $rgbStart[0]) * $t);
            $g = (int) round($rgbStart[1] + ($rgbEnd[1] - $rgbStart[1]) * $t);
            $b = (int) round($rgbStart[2] + ($rgbEnd[2] - $rgbStart[2]) * $t);
            $col = imagecolorallocate($im, $r, $g, $b);
            imageline($im, 0, $y, $w, $y, $col);
        }

        $card = imagecolorallocatealpha($im, 15, 23, 42, 45);
        imagefilledrectangle($im, 60, 80, $w - 60, $h - 80, $card);

        $accent = imagecolorallocate($im, 255, 255, 255);
        $subtle = imagecolorallocate($im, 203, 213, 225);

        imagefilledellipse($im, 150, 180, 72, 72, $accent);
        imagefilledrectangle($im, 220, 155, 650, 175, $accent);
        imagefilledrectangle($im, 220, 195, 520, 210, $subtle);

        imagestring($im, 5, 110, 275, $title, $accent);
        imagestring($im, 3, 110, 315, 'MessengerApp WebSocket - Fichier de demonstration', $subtle);

        ob_start();
        imagepng($im);
        $bytes = ob_get_clean();
        imagedestroy($im);

        return $bytes;
    }

    private function generateMinimalPdf(string $text): string
    {
        $escaped = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $text);
        $stream = "BT /F1 14 Tf 50 720 Td ({$escaped}) Tj ET";
        $objects = [
            "1 0 obj << /Type /Catalog /Pages 2 0 R >> endobj\n",
            "2 0 obj << /Type /Pages /Kids [3 0 R] /Count 1 >> endobj\n",
            "3 0 obj << /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >> endobj\n",
            "4 0 obj << /Length " . strlen($stream) . " >> stream\n{$stream}\nendstream endobj\n",
            "5 0 obj << /Type /Font /Subtype /Type1 /BaseFont /Helvetica >> endobj\n",
        ];

        $pdf = "%PDF-1.4\n";
        $offsets = [0];
        foreach ($objects as $obj) {
            $offsets[] = strlen($pdf);
            $pdf .= $obj;
        }
        $xrefOffset = strlen($pdf);
        $pdf .= "xref\n0 " . (count($objects) + 1) . "\n";
        $pdf .= "0000000000 65535 f \n";
        for ($i = 1; $i <= count($objects); $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }
        $pdf .= "trailer << /Size " . (count($objects) + 1) . " /Root 1 0 R >>\nstartxref\n{$xrefOffset}\n%%EOF";

        return $pdf;
    }

    private function generateSineWav(int $seconds, float $freq): string
    {
        $sampleRate = 8000;
        $numSamples = $seconds * $sampleRate;
        $dataSize = $numSamples * 2;
        $header = pack(
            'A4VA4A4VvvVVvvA4V',
            'RIFF',
            36 + $dataSize,
            'WAVE',
            'fmt ',
            16,
            1,
            1,
            $sampleRate,
            $sampleRate * 2,
            2,
            16,
            'data',
            $dataSize
        );

        $samples = '';
        for ($i = 0; $i < $numSamples; $i++) {
            $env = sin(M_PI * $i / $numSamples);
            $val = (int) round(6000 * $env * sin(2 * M_PI * $freq * $i / $sampleRate));
            $samples .= pack('s', $val);
        }

        return $header . $samples;
    }
}
