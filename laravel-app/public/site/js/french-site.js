(function () {
    'use strict';

    const translations = {
        'Login': 'Connexion',
        'Welcome to login': 'Bienvenue',
        'Register_First': 'Inscription',
        'Welcome to register': 'Créer un compte',
        'Mobile phone number': 'Numéro de téléphone mobile',
        'Phone number': 'Numéro de téléphone',
        'Password': 'Mot de passe',
        'Please enter your phone number': 'Saisissez votre numéro de téléphone',
        'Please enter a phone number': 'Saisissez un numéro de téléphone',
        'Please enter password': 'Saisissez votre mot de passe',
        'Please enter Invitation Code': 'Saisissez le code de parrainage',
        'Invitation Code': 'Code de parrainage',
        'Verification code (OTP)': 'Code de vérification (OTP)',
        'Verification code': 'Code de vérification',
        'Please enter the OTP': 'Saisissez le code de vérification',
        'Incorrect OTP': 'Code de vérification incorrect',
        'Send': 'Envoyer',
        'Login Now': 'Se connecter',
        'Register Now': 'Créer mon compte',
        "Don't have an account?": 'Vous n’avez pas de compte ?',
        'Existing account?': 'Vous avez déjà un compte ?',
        'Sign up': 'S’inscrire',
        'Success..': 'Opération réussie.',
        'Success...': 'Opération réussie.',
        'Home': 'Accueil',
        'Home_First': 'Accueil',
        'Products': 'Produits',
        'Our products': 'Nos produits',
        'my product': 'Mes produits',
        'team': 'Équipe',
        'Team': 'Équipe',
        'Account': 'Compte',
        'Orders': 'Commandes',
        'Recharge': 'Recharger',
        'Withdrawal': 'Retrait',
        'Help': 'Aide',
        'Online Service': 'Assistance en ligne',
        'Open the games page': 'Ouvrir la page des jeux',
        '**Authorized Announcement**': '**Annonce officielle**',
        '**Common Queries**': '**Questions fréquentes**',
        '** While using the platform**': '** À propos de la plateforme**',
        'Telegram Channel': 'Canal Telegram',
        'My Team': 'Mon équipe',
        'Track your referrals and team activity across three levels.': 'Suivez vos filleuls et l’activité de votre équipe sur trois niveaux.',
        'Team overview': 'Vue d’ensemble de l’équipe',
        'Total team members': 'Membres au total',
        'Active members': 'Membres actifs',
        'Invite your team': 'Invitez votre équipe',
        'Copy invitation link': 'Copier le lien d’invitation',
        'Copy invitation code': 'Copier le code de parrainage',
        'Team by level': 'Équipe par niveau',
        'Approved deposits': 'Dépôts approuvés',
        'Approved withdrawals': 'Retraits approuvés',
        'Commission earned': 'Commissions perçues',
        'No members in this level yet.': 'Aucun membre à ce niveau pour le moment.',
        'No products are currently available.': 'Aucun produit n’est disponible pour le moment.',
        "You haven't purchased any products yet.": 'Vous n’avez pas encore acheté de produit.',
        'Buy': 'Acheter',
        'Each Price': 'Prix unitaire',
        'Revenue': 'Revenu',
        'Daily Earnings': 'Gains quotidiens',
        'Total Revenue': 'Revenu total',
        'Fixed Fund': 'Fonds à taux fixe',
        'Welfare Fund': 'Fonds de bien-être',
        'Activity Fund': 'Fonds d’activités',
        'Account balance': 'Solde du compte',
        'Balance': 'Solde',
        'Total Buy': 'Achats totaux',
        'My Orders': 'Mes commandes',
        'Application service': 'Service d’assistance',
        'Bank Card': 'Compte de retrait',
        'Bill': 'Relevé',
        'About': 'À propos',
        'Help Center': 'Centre d’aide',
        'Info': 'Informations',
        'Trade Password': 'Mot de passe de transaction',
        'Logout': 'Déconnexion',
        'No bank card': 'Aucun compte bancaire',
        'Please add bank card': 'Veuillez ajouter un compte bancaire',
        'About Us_First': 'À propos',
        'About Us': 'À propos de nous',
        'Who We Are': 'Qui sommes-nous ?',
        'Our purpose': 'Notre raison d’être',
        'Our purpose is reimagining energy for people and our planet. We want to help the world reach net zero and improve people’s lives.': 'Notre raison d’être est de repenser l’énergie pour les populations et la planète. Nous voulons contribuer à la neutralité carbone et améliorer la vie des gens.',
        'We will aim to dramatically reduce carbon in our operations and in our production, and grow new low carbon businesses, products and services.': 'Nous nous efforcerons de réduire considérablement les émissions de carbone de nos opérations et de notre production, et de développer de nouvelles activités, de nouveaux produits et services à faibles émissions de carbone.',
        'We will advocate for fundamental and rapid progress towards Paris and strive to be a leader in transparency.': 'Nous plaiderons en faveur de progrès fondamentaux et rapides vers l’Accord de Paris et nous nous efforcerons d’être un chef de file en matière de transparence.',
        'We know we don’t have all the answers and will listen and work with others.': 'Nous savons que nous n’avons pas toutes les réponses. Nous écouterons les autres et travaillerons avec eux.',
        'We want to be an energy company with purpose; one that is trusted by society, valued by shareholders and motivating for everyone who works at bp.': 'Nous voulons être une entreprise énergétique engagée, digne de confiance pour la société, appréciée des actionnaires et motivante pour toutes les personnes qui travaillent chez bp.',
        'We believe we have the experience and expertise, the relationships and the reach, the skill and the will, to do this.': 'Nous pensons avoir l’expérience, l’expertise, les relations, la portée, les compétences et la volonté nécessaires pour y parvenir.',
        'Our strategy': 'Notre stratégie',
        'We are transforming from an international oil company to an integrated energy company. Our strategy is focused on three key areas of activity, which include our five transition growth engines. Our sustainability frame and the power of integration underpins and connects it all.': 'Nous sommes en pleine transformation, passant d’une compagnie pétrolière internationale à une entreprise énergétique intégrée. Notre stratégie s’articule autour de trois axes d’activité clés, qui comprennent nos cinq moteurs de croissance pour la transition. Notre démarche de développement durable et la force de l’intégration sous-tendent et unifient l’ensemble de nos actions.',
        'a Bioenergy includes customer-facing and midstream biofuels activities that form part of convenience and mobility.': 'La bioénergie comprend les activités liées aux biocarburants destinées aux clients et aux acteurs intermédiaires, qui contribuent à la commodité et à la mobilité.',
        "Since we set out our strategy in 2020, our track record of delivery has given us increased confidence as we invest in bp's transition and the energy transition.": 'Depuis que nous avons défini notre stratégie en 2020, nos résultats concrets ont renforcé notre confiance dans les investissements liés à la transition de bp et à la transition énergétique.',
        'Resilient hydrocarbons': 'Hydrocarbures résilients',
        'Convenience and mobility': 'Commodité et mobilité',
        'Low carbon energy': 'Énergie bas carbone',
        'What makes us different': 'Ce qui nous distingue',
        'We believe we have the scale and expertise to navigate complex markets and manage increasingly integrated energy systems.': 'Nous pensons disposer de l’envergure et de l’expertise nécessaires pour évoluer sur des marchés complexes et gérer des systèmes énergétiques de plus en plus intégrés.',
        'Integrating energy systems – harnessing our collective capabilities as the energy system transitions, helping more customers get the energy they want and creating value for our shareholders.': 'Intégrer les systèmes énergétiques : mobiliser nos compétences collectives pendant la transition énergétique, aider davantage de clients à accéder à l’énergie qu’ils souhaitent et créer de la valeur pour nos actionnaires.',
        'Partnering with countries, cities and industries – by leveraging relationships and building new partnerships we aim to provide integrated energy and mobility solutions to help cities and industries reduce carbon emissions while creating exciting business opportunities.': 'Nouer des partenariats avec les pays, les villes et les industries : mettre à profit nos relations et en créer de nouvelles pour proposer des solutions intégrées d’énergie et de mobilité, réduire les émissions de carbone et développer des opportunités commerciales.',
        'Driving digital innovation – we innovate with a strong focus on digital to drive operational efficiencies, empower our workforce and engage better with our customers. This includes building new businesses through bp ventures and Launchpad.': 'Accélérer l’innovation numérique : nous misons sur le numérique pour améliorer l’efficacité opérationnelle, donner les moyens d’agir à nos équipes et mieux accompagner nos clients. Cela comprend le développement de nouvelles activités avec bp ventures et Launchpad.',
        'Tasks': 'Tâches',
        'Total Commission Rate': 'Taux total de commission',
        'Reward Description': 'Description des récompenses',
        'Every time you purchase a product or invite a valid member, you will get an additional chance to win a prize!': 'Chaque achat d’un produit ou invitation d’un membre valide vous donne une chance supplémentaire de gagner un prix !',
        'Invite Link': 'Lien d’invitation',
        'Invitation QR code': 'Code QR d’invitation',
        'Invitation tasks': 'Missions de parrainage',
        'Reward:': 'Récompense :',
        'Recharge amount': 'Montant du rechargement',
        'Quick Amount': 'Montants rapides',
        'Recharge Now': 'Recharger maintenant',
        'Channel': 'Moyen de paiement',
        'Explain': 'Informations importantes',
        'Select payment channel': 'Choisissez un moyen de paiement',
        'Enter recharge amount': 'Saisissez le montant du rechargement',
        '1. Please do not modify the deposit amount. Unauthorized modification of the deposit amount will result in the deposit not being credited': '1. Ne modifiez pas le montant du dépôt. Tout montant modifié risque de ne pas être crédité.',
        '2. Each deposit requires payment to be initiated through this page, please do not save the payment': '2. Chaque dépôt doit être initié depuis cette page. N’enregistrez pas le paiement.',
        '3. Deposit received within 5 minutes, if not received within 5 minutes, please contact online customer service for processing': '3. Le dépôt est généralement reçu sous 5 minutes. Si ce n’est pas le cas, contactez l’assistance en ligne.',
        '4. Due to too many deposit users, please try multiple times to obtain the deposit link or try again after a period of time': '4. En cas d’affluence, réessayez pour obtenir le lien de dépôt ou patientez quelques instants.',
        'withdraw': 'Retrait',
        'Apply Withdrawal': 'Demander un retrait',
        'Withdrawal Record': 'Historique des retraits',
        'Withdrawal amount 60-80000': 'Montant du retrait',
        'trade password': 'Mot de passe de transaction',
        'Choose a bank card': 'Choisissez un compte de retrait',
        '1. The daily market promotion time is from 11:00:00 to 18:00:00': '1. Les retraits sont traités chaque jour de 11 h à 18 h.',
        '2. Single withdrawal amount between 60 and 80000': '2. Le montant d’un retrait doit respecter les limites indiquées.',
        '3. For the convenience of financial settlement, you can only apply for withdrawal 1 time a day': '3. Pour faciliter les règlements, une seule demande de retrait est autorisée par jour.',
        '4. Withdrawal tax rate: 2%': '4. Frais de retrait : 2 %.',
        'Bank Card Info': 'Informations du compte de retrait',
        'Please Select Bank': 'Sélectionnez un établissement',
        'Add bank card': 'Ajouter un compte de retrait',
        '1. You can only add one bank card for withdrawal purposes': '1. Vous pouvez ajouter un seul compte de retrait.',
        '2. Bank card number cannot contain letters and symbols': '2. Le numéro du compte ne doit contenir ni lettres ni symboles.',
        'Balance Details': 'Détails du solde',
        'All': 'Tout',
        'No more': 'Fin de la liste',
        'Recharge History': 'Historique des rechargements',
        'Recharge Input': 'Dépôt',
        'Team Commission History': 'Historique des commissions d’équipe',
        'Commission': 'Commission',
        'Level': 'Niveau',
        'Online service': 'Assistance en ligne',
        'Working hours: 08:00-18:00': 'Heures d’ouverture : 08 h–18 h',
        'Telegram': 'Telegram',
        'Follow our official telegram channel for the latest news and discounts.': 'Suivez notre canal Telegram officiel pour recevoir les dernières actualités et offres.',
        'Your deposit has not been received yet?': 'Votre dépôt n’a pas encore été reçu ?',
        'After successfully charging your account, if the balance has not been entered into your account, please provide it here and customer service personnel will assist you in handling it!': 'Si votre dépôt a été effectué mais que le solde n’apparaît pas, transmettez les informations ici. Notre assistance vous aidera.',
        'Update Trade Password': 'Modifier le mot de passe de transaction',
        '1. The transaction password is an important credential for you to withdraw funds, add bank accounts, and delete bank accounts. Please ensure proper storage.': '1. Le mot de passe de transaction est nécessaire pour retirer des fonds et gérer vos comptes de retrait. Conservez-le en lieu sûr.',
        '2. Do not set the transaction password to match the login password.': '2. N’utilisez pas le même mot de passe que pour la connexion.',
        'Send Money': 'Envoyer de l’argent',
        'Total Amount Payable:': 'Montant total à payer :',
        'Total Amount to be paid': 'Montant total à payer',
        'choose payment method': 'Choisissez un moyen de paiement',
        'Click To Show QRCode': 'Appuyez pour afficher le code QR',
        'Use Mobile Scan Code to Pay': 'Scannez avec votre téléphone pour payer',
        'Make sure for payment all requirement is ready.': 'Vérifiez que toutes les informations de paiement sont prêtes.',
        'Pay': 'Payer',
        'Upload Slip': 'Téléverser le justificatif',
        'Enter Payment Transaction ID': 'Saisissez l’identifiant de transaction',
        'I have made the payment': 'J’ai effectué le paiement',
        'Bank': 'Établissement',
        'Account Address': 'Coordonnées du compte',
        'Deposit Amount': 'Montant du dépôt',
        'copy': 'Copier',
        'Copied success..': 'Copie effectuée.',
        'Deposit Confirm': 'Confirmation du dépôt',
        'Account ban.': 'Compte suspendu.',
        'Incorrect login information.': 'Identifiants incorrects.',
        'Login Successful': 'Connexion réussie.',
        'Registration Fail': 'Échec de l’inscription.',
        'Phone number exist': 'Ce numéro de téléphone est déjà utilisé.',
        'Refer code is required': 'Le code de parrainage est obligatoire.',
        'Successful': 'Opération réussie.',
        'Deposit Success': 'Dépôt enregistré.',
        'Deposit Success.': 'Dépôt enregistré.',
        'Method not available.': 'Moyen de paiement indisponible.',
        'You dont have enough recharge balance': 'Votre solde de rechargement est insuffisant.',
        'You dont have enough withdrawal balance': 'Votre solde de retrait est insuffisant.',
        'You need to invest before you withdraw': 'Vous devez investir avant de demander un retrait.',
        'You currently have low balance.': 'Votre solde est insuffisant.',
        'Investment Successful.': 'Investissement effectué avec succès.',
        'Package not found.': 'Offre introuvable.',
        'Package is Inactive.': 'Cette offre est inactive.',
        'You must purchase the required packages first.': 'Vous devez d’abord acheter les offres requises.',
        'You have reached the maximum purchase limit for this package.': 'Vous avez atteint la limite d’achat de cette offre.',
        'Congratulations daily checkin': 'Félicitations pour votre pointage quotidien',
        'Already Checkin': 'Vous avez déjà confirmé votre présence aujourd’hui.',
        'Success.': 'Opération réussie.',
        'First created bank account': 'Ajoutez d’abord un compte de retrait.',
        'No products are currently available in this category.': 'Aucun produit n’est disponible dans cette catégorie pour le moment.',
        'Active': 'Actif',
        'Inactive': 'Inactif',
        'Sold Out': 'Épuisé',
        'Completed': 'Terminé',
        'Earning:': 'Gains :',
        'Rcv': 'Reçu',
        'Copy failed. Please copy the value manually.': 'La copie a échoué. Copiez la valeur manuellement.',
        'You have no data': 'Aucune donnée disponible',
        'No Data': 'Aucune donnée disponible',
        'Pending': 'En attente',
        'Approved': 'Approuvé',
        'Rejected': 'Rejeté',
        'Deposit': 'Dépôt',
        'Withdraw': 'Retrait',
        'Income': 'Revenus',
        'Total income': 'Revenus totaux',
        'Account information': 'Informations du compte',
        'Personal details': 'Informations personnelles',
        'Name': 'Nom',
        'Phone': 'Téléphone',
        'Email': 'Adresse e-mail',
        'Save': 'Enregistrer',
        'Submit': 'Envoyer',
        'Cancel': 'Annuler',
        'Confirm': 'Confirmer',
        'Back': 'Retour',
        'Copy': 'Copier',
        'Update': 'Mettre à jour',
        'Change password': 'Modifier le mot de passe',
        'Current password': 'Mot de passe actuel',
        'New password': 'Nouveau mot de passe',
        'Confirm password': 'Confirmer le mot de passe',
        'Please enter your name': 'Saisissez votre nom',
        'Please enter your password': 'Saisissez votre mot de passe',
        'Please select': 'Veuillez sélectionner',
        'Please select a bank': 'Veuillez choisir un établissement',
        'Check in': 'Pointage quotidien',
        'Daily check-in': 'Pointage quotidien',
        'Invite': 'Parrainer',
        'Invite friends': 'Inviter des amis',
        'Share': 'Partager',
        'Copy link': 'Copier le lien',
        'Scan to join': 'Scanner pour rejoindre',
        'Recharge Record': 'Historique des rechargements',
        'Deposit History': 'Historique des dépôts',
        'Withdraw Record': 'Historique des retraits',
        'Transaction record': 'Historique des transactions',
        'Transaction history': 'Historique des transactions',
        'Commission history': 'Historique des commissions',
        'Search': 'Rechercher',
        'Date': 'Date',
        'Time': 'Heure',
        'Status': 'Statut',
        'Amount': 'Montant',
        'Details': 'Détails',
        'Deposit amount': 'Montant du dépôt',
        'Withdrawal amount': 'Montant du retrait',
        'Payment method': 'Moyen de paiement',
        'Payment channel': 'Moyen de paiement',
        'Transaction ID': 'Identifiant de transaction',
        'Please enter the transaction ID': 'Saisissez l’identifiant de transaction',
        'Copied successfully': 'Copié avec succès',
        'Not Ready Scan': 'Le paiement par code QR n’est pas encore disponible.',
        'Not Ready Operator': 'Ce moyen de paiement n’est pas encore disponible.',
        'Service not available. Try again later.': 'Service indisponible. Réessayez plus tard.',
        'Loading...': 'Chargement…',
        'Success': 'Réussi',
        'UPI CheckOut': 'Paiement',
        'Selected Amount:': 'Montant sélectionné :',
        'Enter your account number:': 'Saisissez votre numéro de compte :',
        'Enter your payment transaction ID:': 'Saisissez l’identifiant de la transaction :',
        'Agree & Submit': 'Accepter et envoyer',
        'Your withdraw request has been approved': 'Votre demande de retrait a été approuvée.',
        'Withdraw under review it we take within 5 minutes or less': 'Votre demande de retrait est en cours de traitement.',
        'Withdraw time 10AM to 5PM': 'Les retraits sont disponibles de 10 h à 17 h.',
        "You don't have enough withdrawal balance to charge": 'Votre solde de retrait est insuffisant.',
        "You can't withdraw now, Payment method not available": 'Le moyen de paiement n’est pas disponible pour les retraits.',
        "You can't withdraw now, Service not available. Try again later.": 'Le service est indisponible. Réessayez plus tard.',
        'Account number mismatch': 'Le numéro de compte ne correspond pas.',
        'Order Id mismatch': 'L’identifiant de commande ne correspond pas.',
        "you can't select Payment method": 'Choisissez un moyen de paiement.',
        'Phone number exist': 'Ce numéro de téléphone est déjà utilisé.',
        'Refer code is required': 'Le code de parrainage est obligatoire.'
    };

    const dynamicTranslations = [
        [/^View (\d+) team members$/, 'Voir $1 membres de l’équipe'],
        [/^Level (\d+)$/, 'Niveau $1'],
        [/^(\d+) active \/ (\d+) total$/, '$1 actifs / $2 au total'],
        [/^(\d+) members$/, '$1 membres'],
        [/^Joined (.+)$/, 'Inscrit le $1'],
        [/^Team size:\s*(.+)$/, 'Taille de l’équipe : $1'],
        [/^Invitation link copied\.$/, 'Lien d’invitation copié.'],
        [/^Invitation code copied\.$/, 'Code de parrainage copié.'],
        [/^OTP sent:\s*(.+)$/, 'Code de vérification envoyé : $1']
    ];

    function translate(value) {
        const leading = (value.match(/^\s*/) || [''])[0];
        const trailing = (value.match(/\s*$/) || [''])[0];
        const normalized = value.trim().replace(/\s+/g, ' ');
        if (!normalized) return value;

        if (Object.prototype.hasOwnProperty.call(translations, normalized)) {
            return leading + translations[normalized] + trailing;
        }

        for (const [pattern, replacement] of dynamicTranslations) {
            if (pattern.test(normalized)) {
                return leading + normalized.replace(pattern, replacement) + trailing;
            }
        }

        return value;
    }

    function translateNode(node) {
        const parent = node.parentElement;
        if (!parent || parent.closest('script, style, textarea, code, pre')) return;
        const updated = translate(node.nodeValue || '');
        if (updated !== node.nodeValue) node.nodeValue = updated;
    }

    function translateElement(element) {
        ['placeholder', 'title', 'aria-label', 'alt', 'value'].forEach((attribute) => {
            if (!element.hasAttribute(attribute)) return;
            const original = element.getAttribute(attribute);
            const updated = translate(original);
            if (updated !== original) element.setAttribute(attribute, updated);
        });
    }

    function translatePage(root) {
        const walker = document.createTreeWalker(root, NodeFilter.SHOW_TEXT);
        let node;
        while ((node = walker.nextNode())) translateNode(node);
        if (root.nodeType === Node.ELEMENT_NODE) translateElement(root);
        root.querySelectorAll('*').forEach(translateElement);
    }

    function start() {
        document.documentElement.lang = 'fr';
        translatePage(document.documentElement);

        document.addEventListener('click', (event) => {
            const toggle = event.target.closest('.password-toggle');
            if (!toggle) return;

            const input = toggle.closest('.layui-input-wrap')?.querySelector('input[name="password"]');
            if (!input) return;

            input.type = input.type === 'password' ? 'text' : 'password';
            toggle.setAttribute(
                'aria-label',
                input.type === 'password' ? 'Afficher le mot de passe' : 'Masquer le mot de passe'
            );
        });

        if ('MutationObserver' in window) {
            const observer = new MutationObserver((records) => {
                records.forEach((record) => {
                    if (record.type === 'characterData') {
                        translateNode(record.target);
                    } else {
                        record.addedNodes.forEach((node) => {
                            if (node.nodeType === Node.TEXT_NODE) {
                                translateNode(node);
                            } else if (node.nodeType === Node.ELEMENT_NODE) {
                                translatePage(node);
                            }
                        });
                    }
                });
            });
            observer.observe(document.documentElement, {
                childList: true,
                characterData: true,
                subtree: true
            });
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', start, { once: true });
    } else {
        start();
    }
})();
