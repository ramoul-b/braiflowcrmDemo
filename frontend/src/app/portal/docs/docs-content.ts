import { LocalizedText } from './nav';

export type ModuleDocContent = {
  positioning: LocalizedText;
  useCases: LocalizedText[];
  operatingModel: LocalizedText[];
  kpis: LocalizedText[];
};

export type ChapterDocContent = {
  summary: LocalizedText;
  outcomes: LocalizedText[];
  checklist: LocalizedText[];
  pitfalls: LocalizedText[];
};

export const MODULE_DOC_CONTENT: Record<string, ModuleDocContent> = {
  'getting-started': {
    positioning: {
      en: 'Foundation track to onboard a tenant from zero to first production flow.',
      fr: 'Parcours fondation pour passer d un tenant vide au premier flux en production.',
      it: 'Percorso base per portare un tenant da zero al primo flusso in produzione.',
    },
    useCases: [
      {
        en: 'New account onboarding after registration.',
        fr: 'Onboarding d un nouveau compte apres inscription.',
        it: 'Onboarding di un nuovo account dopo registrazione.',
      },
      {
        en: 'Kickoff workshop with owner and manager roles.',
        fr: 'Workshop de demarrage avec owner et manager.',
        it: 'Workshop di avvio con owner e manager.',
      },
    ],
    operatingModel: [
      {
        en: 'Run setup once, then validate with a pilot team.',
        fr: 'Executer le setup puis valider avec une equipe pilote.',
        it: 'Eseguire setup e validare con un team pilota.',
      },
      {
        en: 'Freeze governance rules before scaling users.',
        fr: 'Geler les regles de gouvernance avant de scaler les utilisateurs.',
        it: 'Bloccare le regole di governance prima di scalare gli utenti.',
      },
    ],
    kpis: [
      {
        en: 'Time to first value (first deal/quote created).',
        fr: 'Temps vers premiere valeur (premier deal/devis cree).',
        it: 'Tempo alla prima evidenza di valore (primo deal/preventivo).',
      },
      {
        en: 'Onboarding completion rate by role.',
        fr: 'Taux de completion onboarding par role.',
        it: 'Tasso di completamento onboarding per ruolo.',
      },
    ],
  },
  'core-crm': {
    positioning: {
      en: 'System of record for contacts, companies, pipeline and sales execution.',
      fr: 'Systeme de reference pour contacts, entreprises, pipeline et execution commerciale.',
      it: 'Sistema di riferimento per contatti, aziende, pipeline ed esecuzione commerciale.',
    },
    useCases: [
      { en: 'Lead qualification and conversion.', fr: 'Qualification et conversion des leads.', it: 'Qualifica e conversione lead.' },
      { en: 'Pipeline hygiene and owner accountability.', fr: 'Hygiene du pipeline et responsabilite owner.', it: 'Igiene del pipeline e responsabilita owner.' },
    ],
    operatingModel: [
      { en: 'Weekly pipeline review by stage and owner.', fr: 'Revue pipeline hebdo par etape et owner.', it: 'Review pipeline settimanale per stage e owner.' },
      { en: 'Daily activity SLA for hot leads and open deals.', fr: 'SLA activites journalier sur leads chauds et deals ouverts.', it: 'SLA attivita giornaliero su lead caldi e deal aperti.' },
    ],
    kpis: [
      { en: 'Lead to opportunity conversion rate.', fr: 'Taux de conversion lead vers opportunite.', it: 'Tasso conversione lead in opportunita.' },
      { en: 'Deals with next activity scheduled.', fr: 'Deals avec prochaine activite planifiee.', it: 'Deal con prossima attivita pianificata.' },
    ],
  },
  'sales-billing': {
    positioning: {
      en: 'Quote-to-cash operating layer linking products, quotes, invoices and collections.',
      fr: 'Couche operationnelle quote-to-cash reliant produits, devis, factures et encaissements.',
      it: 'Layer operativo quote-to-cash che collega prodotti, preventivi, fatture e incassi.',
    },
    useCases: [
      { en: 'From approved quote to paid invoice.', fr: 'Du devis approuve a la facture payee.', it: 'Da preventivo approvato a fattura incassata.' },
      { en: 'Credit note and partial payment management.', fr: 'Gestion des avoirs et paiements partiels.', it: 'Gestione note di credito e pagamenti parziali.' },
    ],
    operatingModel: [
      { en: 'Daily AR follow-up and blocked invoice tracking.', fr: 'Suivi quotidien AR et factures bloquees.', it: 'Monitoraggio quotidiano AR e fatture bloccate.' },
      { en: 'Monthly reconciliation between CRM and accounting.', fr: 'Reconciliation mensuelle CRM-compta.', it: 'Riconciliazione mensile tra CRM e contabilita.' },
    ],
    kpis: [
      { en: 'Quote acceptance rate and cycle time.', fr: 'Taux d acceptation devis et cycle time.', it: 'Tasso di accettazione preventivi e cycle time.' },
      { en: 'DSO and overdue invoice ratio.', fr: 'DSO et ratio factures echues.', it: 'DSO e rapporto fatture scadute.' },
    ],
  },
  automations: {
    positioning: {
      en: 'No-code workflow engine to standardize cross-module execution.',
      fr: 'Moteur workflow no-code pour standardiser les executions transverses.',
      it: 'Motore workflow no-code per standardizzare esecuzioni cross-modulo.',
    },
    useCases: [
      { en: 'Auto-routing, SLA alerts, and status updates.', fr: 'Routage auto, alertes SLA et mises a jour statut.', it: 'Instradamento auto, alert SLA e aggiornamenti stato.' },
      { en: 'Approval gate before risky actions.', fr: 'Gate d approbation avant actions risquees.', it: 'Gate di approvazione prima di azioni rischiose.' },
    ],
    operatingModel: [
      { en: 'Design in simulate mode, release in execute mode.', fr: 'Concevoir en simulate puis publier en execute.', it: 'Progettare in simulate e rilasciare in execute.' },
      { en: 'Own a weekly run review with error triage.', fr: 'Revue hebdo des runs avec triage erreurs.', it: 'Review settimanale run con triage errori.' },
    ],
    kpis: [
      { en: 'Workflow success rate and median duration.', fr: 'Taux de succes workflows et duree mediane.', it: 'Tasso successo workflow e durata mediana.' },
      { en: 'Manual steps removed per process.', fr: 'Etapes manuelles supprimees par processus.', it: 'Step manuali eliminati per processo.' },
    ],
  },
  'ai-pack': {
    positioning: {
      en: 'AI assistance layer for summaries, drafting and prioritization.',
      fr: 'Couche IA d assistance pour resumes, redaction et priorisation.',
      it: 'Layer IA di assistenza per riassunti, scrittura e prioritizzazione.',
    },
    useCases: [
      { en: 'Summarize account context before calls.', fr: 'Resumer le contexte compte avant rendez-vous.', it: 'Riassumere il contesto account prima delle call.' },
      { en: 'Draft follow-up emails and commercial messages.', fr: 'Rediger emails de suivi et messages commerciaux.', it: 'Redigere email di follow-up e messaggi commerciali.' },
    ],
    operatingModel: [
      { en: 'Enable on selected teams first.', fr: 'Activer d abord sur equipes cibles.', it: 'Abilitare prima su team pilota.' },
      { en: 'Review prompt quality and audit traces monthly.', fr: 'Revoir qualite prompts et traces audit mensuellement.', it: 'Rivedere qualita prompt e audit trail mensilmente.' },
    ],
    kpis: [
      { en: 'Time saved per rep per week.', fr: 'Temps gagne par commercial par semaine.', it: 'Tempo risparmiato per commerciale a settimana.' },
      { en: 'AI acceptance rate on generated drafts.', fr: 'Taux d adoption des brouillons IA.', it: 'Tasso di adozione dei draft IA.' },
    ],
  },
  'ai-agents': {
    positioning: {
      en: 'Governed agent orchestration with approval and safety limits.',
      fr: 'Orchestration d agents sous gouvernance avec approbation et limites.',
      it: 'Orchestrazione agenti con governance, approvazioni e limiti di sicurezza.',
    },
    useCases: [
      { en: 'Assisted mode recommendations for operators.', fr: 'Recommandations en mode assiste pour operateurs.', it: 'Raccomandazioni in modalita assistita per operatori.' },
      { en: 'Auto mode for low-risk repetitive actions.', fr: 'Mode auto sur actions repetitives a faible risque.', it: 'Modalita auto per azioni ripetitive a basso rischio.' },
    ],
    operatingModel: [
      { en: 'Approval workflow required for high-impact actions.', fr: 'Workflow d approbation obligatoire pour actions a impact.', it: 'Workflow approvazione obbligatorio per azioni ad alto impatto.' },
      { en: 'Track action logs and rollback playbook.', fr: 'Suivre journaux d action et playbook rollback.', it: 'Tracciare action log e playbook di rollback.' },
    ],
    kpis: [
      { en: 'Agent action approval latency.', fr: 'Latence d approbation des actions agent.', it: 'Latenza approvazione azioni agente.' },
      { en: 'Execution success ratio with zero cross-tenant leak.', fr: 'Ratio succes execution sans fuite cross-tenant.', it: 'Rapporto successo esecuzione senza leak cross-tenant.' },
    ],
  },
  'country-packs': {
    positioning: {
      en: 'Country compliance packs for invoicing, tax rules and legal formatting.',
      fr: 'Packs conformite pays pour facturation, fiscalite et format legal.',
      it: 'Pacchetti compliance paese per fatturazione, regole fiscali e formato legale.',
    },
    useCases: [
      { en: 'Italy e-invoicing (FatturaPA / SDI).', fr: 'E-invoicing Italie (FatturaPA / SDI).', it: 'Fatturazione elettronica Italia (FatturaPA / SDI).' },
      { en: 'France legal mentions and Factur-X readiness.', fr: 'Mentions legales France et preparation Factur-X.', it: 'Menzioni legali Francia e readiness Factur-X.' },
    ],
    operatingModel: [
      { en: 'Validate legal identifiers at onboarding.', fr: 'Valider identifiants legaux a l onboarding.', it: 'Validare identificativi legali in onboarding.' },
      { en: 'Run monthly compliance checks with accounting.', fr: 'Controle conformite mensuel avec comptabilite.', it: 'Check compliance mensile con contabilita.' },
    ],
    kpis: [
      { en: 'Electronic invoice rejection rate.', fr: 'Taux de rejet facture electronique.', it: 'Tasso di scarto fattura elettronica.' },
      { en: 'Time to correct non-compliant documents.', fr: 'Temps de correction documents non conformes.', it: 'Tempo correzione documenti non conformi.' },
    ],
  },
  configuration: {
    positioning: {
      en: 'Workspace control plane for data model, UI behavior and feature rollout.',
      fr: 'Plan de controle workspace pour modele de donnees, UI et rollout fonctionnalites.',
      it: 'Control plane workspace per modello dati, comportamento UI e rollout feature.',
    },
    useCases: [
      { en: 'Custom fields per process line.', fr: 'Champs personnalises par ligne de process.', it: 'Campi personalizzati per linea di processo.' },
      { en: 'Feature rollouts by tenant maturity.', fr: 'Rollout de features selon maturite tenant.', it: 'Rollout feature in base alla maturita tenant.' },
    ],
    operatingModel: [
      { en: 'Config changes managed through release checklist.', fr: 'Changements config geres via checklist release.', it: 'Modifiche config gestite tramite checklist release.' },
      { en: 'Keep default templates versioned.', fr: 'Versionner les templates par defaut.', it: 'Versionare i template di default.' },
    ],
    kpis: [
      { en: 'Config drift incidents per month.', fr: 'Incidents de derive de configuration par mois.', it: 'Incidenti di drift configurazione per mese.' },
      { en: 'Feature adoption after rollout.', fr: 'Adoption des features apres rollout.', it: 'Adozione feature dopo rollout.' },
    ],
  },
  'admin-guide': {
    positioning: {
      en: 'Governance handbook for tenant administrators and security owners.',
      fr: 'Guide gouvernance pour administrateurs tenant et responsables securite.',
      it: 'Manuale governance per amministratori tenant e responsabili sicurezza.',
    },
    useCases: [
      { en: 'Role model and access review.', fr: 'Modele de roles et revue des acces.', it: 'Modello ruoli e revisione accessi.' },
      { en: 'Health and audit supervision.', fr: 'Supervision de sante et audit.', it: 'Supervisione health e audit.' },
    ],
    operatingModel: [
      { en: 'Quarterly permission recertification.', fr: 'Recertification trimestrielle des permissions.', it: 'Recertificazione trimestrale permessi.' },
      { en: 'Monthly backup restore drill.', fr: 'Exercice mensuel de restauration backup.', it: 'Drill mensile restore backup.' },
    ],
    kpis: [
      { en: 'Privileged accounts with MFA and review status.', fr: 'Comptes privilegies avec MFA et statut revue.', it: 'Account privilegiati con MFA e stato review.' },
      { en: 'MTTR on admin incidents.', fr: 'MTTR sur incidents admin.', it: 'MTTR su incidenti admin.' },
    ],
  },
  portal: {
    positioning: {
      en: 'Customer-facing surface for quotes, invoices and secure access flows.',
      fr: 'Surface client pour devis, factures et acces securise.',
      it: 'Superficie cliente per preventivi, fatture e accesso sicuro.',
    },
    useCases: [
      { en: 'Quote acceptance without back-office access.', fr: 'Acceptation devis sans acces back-office.', it: 'Accettazione preventivo senza accesso back-office.' },
      { en: 'Invoice download and payment readiness.', fr: 'Telechargement facture et readiness paiement.', it: 'Download fattura e readiness pagamento.' },
    ],
    operatingModel: [
      { en: 'Monitor portal auth and expiration errors daily.', fr: 'Surveiller erreurs auth/expiration portail chaque jour.', it: 'Monitorare errori auth/scadenza portale ogni giorno.' },
      { en: 'Test link validity on each release.', fr: 'Tester validite des liens a chaque release.', it: 'Testare validita link a ogni release.' },
    ],
    kpis: [
      { en: 'Portal quote acceptance rate.', fr: 'Taux d acceptation devis via portail.', it: 'Tasso accettazione preventivi da portale.' },
      { en: 'Portal support tickets per 100 sessions.', fr: 'Tickets support portail pour 100 sessions.', it: 'Ticket supporto portale ogni 100 sessioni.' },
    ],
  },
  'technical-reference': {
    positioning: {
      en: 'Developer reference for architecture, APIs, events and test strategy.',
      fr: 'Reference developpeur pour architecture, APIs, events et strategie de test.',
      it: 'Riferimento sviluppatore per architettura, API, eventi e strategia test.',
    },
    useCases: [
      { en: 'Build secure third-party integrations.', fr: 'Construire integrations tierces securisees.', it: 'Costruire integrazioni terze sicure.' },
      { en: 'Operate multi-tenant features safely.', fr: 'Operer des features multi-tenant en securite.', it: 'Gestire feature multi-tenant in sicurezza.' },
    ],
    operatingModel: [
      { en: 'API contract checks on each build.', fr: 'Verification des contrats API a chaque build.', it: 'Verifica contratti API a ogni build.' },
      { en: 'Regression tests for permission and scoping.', fr: 'Tests regressions sur permissions et scope.', it: 'Test regressione su permessi e scope.' },
    ],
    kpis: [
      { en: 'Integration failure rate.', fr: 'Taux d echec integration.', it: 'Tasso di errore integrazione.' },
      { en: 'Mean time to diagnose production API issues.', fr: 'Temps moyen de diagnostic incidents API.', it: 'Tempo medio diagnosi incidenti API in produzione.' },
    ],
  },
  deployment: {
    positioning: {
      en: 'Deployment handbook for SaaS operations, shared storage and rollback safety.',
      fr: 'Guide deploiement pour operations SaaS, storage partage et rollback securise.',
      it: 'Manuale deploy per operazioni SaaS, storage condiviso e rollback sicuro.',
    },
    useCases: [
      { en: 'Release automation with zero data loss.', fr: 'Automatisation release sans perte de donnees.', it: 'Automazione release senza perdita dati.' },
      { en: 'Hotfix deployment under incident pressure.', fr: 'Deploiement hotfix sous pression incident.', it: 'Deploy hotfix sotto pressione incidente.' },
    ],
    operatingModel: [
      { en: 'Pre-flight checks before switching current symlink.', fr: 'Pre-flight checks avant bascule symlink current.', it: 'Pre-flight check prima di cambiare symlink current.' },
      { en: 'Post-deploy smoke tests for auth, workflows, PDF.', fr: 'Smoke tests post-deploy sur auth, workflows, PDF.', it: 'Smoke test post-deploy su auth, workflow, PDF.' },
    ],
    kpis: [
      { en: 'Deployment success rate and rollback count.', fr: 'Taux succes deploiement et nombre de rollback.', it: 'Tasso successo deploy e numero rollback.' },
      { en: 'Time to restore after failed release.', fr: 'Temps de restauration apres release ratee.', it: 'Tempo di ripristino dopo release fallita.' },
    ],
  },
  'security-compliance': {
    positioning: {
      en: 'Control framework for secure operations and compliance evidence.',
      fr: 'Cadre de controle pour operations securisees et preuves de conformite.',
      it: 'Framework di controllo per operazioni sicure ed evidenze di compliance.',
    },
    useCases: [
      { en: 'Audit preparation and evidence collection.', fr: 'Preparation audit et collecte de preuves.', it: 'Preparazione audit e raccolta evidenze.' },
      { en: 'Data privacy governance and deletion workflows.', fr: 'Gouvernance privacy et workflows de suppression.', it: 'Governance privacy e workflow di cancellazione.' },
    ],
    operatingModel: [
      { en: 'Monthly control review and remediation backlog.', fr: 'Revue mensuelle des controles et backlog remediation.', it: 'Review mensile controlli e backlog remediation.' },
      { en: 'Track policy exceptions with expiry date.', fr: 'Tracer exceptions de politique avec date d expiration.', it: 'Tracciare eccezioni policy con data di scadenza.' },
    ],
    kpis: [
      { en: 'Open high-risk findings.', fr: 'Nombre de findings haut risque ouverts.', it: 'Numero findings ad alto rischio aperti.' },
      { en: 'Time to close compliance gaps.', fr: 'Temps de fermeture des ecarts conformite.', it: 'Tempo di chiusura gap di compliance.' },
    ],
  },
  runbooks: {
    positioning: {
      en: 'Incident response procedures to reduce MTTR and operational chaos.',
      fr: 'Procedures de reponse incident pour reduire MTTR et chaos operationnel.',
      it: 'Procedure di incident response per ridurre MTTR e caos operativo.',
    },
    useCases: [
      { en: 'Workflow 500 and queue failure triage.', fr: 'Triage Workflow 500 et erreurs de queue.', it: 'Triage workflow 500 ed errori queue.' },
      { en: 'PDF 404 and storage permission incidents.', fr: 'Incidents PDF 404 et permissions storage.', it: 'Incidenti PDF 404 e permessi storage.' },
    ],
    operatingModel: [
      { en: 'On-call checklist with escalation path.', fr: 'Checklist on-call avec chemin d escalation.', it: 'Checklist on-call con percorso di escalation.' },
      { en: 'Post-mortem and action tracking after each major incident.', fr: 'Post-mortem et suivi des actions apres incident majeur.', it: 'Post-mortem e tracciamento azioni dopo ogni incidente maggiore.' },
    ],
    kpis: [
      { en: 'MTTR and recurrence rate by incident class.', fr: 'MTTR et taux de recurrence par classe incident.', it: 'MTTR e tasso di ricorrenza per classe incidente.' },
      { en: 'Runbook coverage of top production incidents.', fr: 'Couverture runbook des incidents production top.', it: 'Copertura runbook dei principali incidenti produzione.' },
    ],
  },
  'release-notes': {
    positioning: {
      en: 'Change communication layer for product, ops and support alignment.',
      fr: 'Couche de communication des changements pour aligner produit, ops et support.',
      it: 'Layer di comunicazione cambiamenti per allineare prodotto, ops e supporto.',
    },
    useCases: [
      { en: 'Release impact briefing by persona.', fr: 'Brief d impact release par persona.', it: 'Brief impatto release per persona.' },
      { en: 'Traceability for customer-facing changes.', fr: 'Tracabilite des changements visibles client.', it: 'Tracciabilita cambiamenti customer-facing.' },
    ],
    operatingModel: [
      { en: 'Publish notes with migration and rollback info.', fr: 'Publier notes avec infos migration et rollback.', it: 'Pubblicare note con info migrazione e rollback.' },
      { en: 'Link support macros to release sections.', fr: 'Relier macros support aux sections release.', it: 'Collegare macro supporto alle sezioni release.' },
    ],
    kpis: [
      { en: 'Support tickets caused by undocumented changes.', fr: 'Tickets support causes par changements non documentes.', it: 'Ticket supporto causati da cambi non documentati.' },
      { en: 'Lead time between deploy and published notes.', fr: 'Lead time entre deploy et publication des notes.', it: 'Lead time tra deploy e pubblicazione note.' },
    ],
  },
  faq: {
    positioning: {
      en: 'Support knowledge accelerator for recurrent functional questions.',
      fr: 'Accelerateur de connaissance support pour questions fonctionnelles recurrentes.',
      it: 'Acceleratore knowledge base supporto per domande funzionali ricorrenti.',
    },
    useCases: [
      { en: 'Self-serve answers for standard issues.', fr: 'Auto-resolution des demandes standard.', it: 'Self-service per richieste standard.' },
      { en: 'Deflect repetitive tickets before escalation.', fr: 'Deflect des tickets repetitifs avant escalation.', it: 'Deflect ticket ripetitivi prima dell escalation.' },
    ],
    operatingModel: [
      { en: 'Update FAQ with every recurring issue cluster.', fr: 'Mettre a jour FAQ a chaque cluster de demandes recurrentes.', it: 'Aggiornare FAQ per ogni cluster di richieste ricorrenti.' },
      { en: 'Tag answers by module and role.', fr: 'Tagger les reponses par module et role.', it: 'Taggare le risposte per modulo e ruolo.' },
    ],
    kpis: [
      { en: 'FAQ deflection rate.', fr: 'Taux de deflection FAQ.', it: 'Tasso di deflection FAQ.' },
      { en: 'Median time to answer by domain.', fr: 'Temps median de reponse par domaine.', it: 'Tempo mediano di risposta per dominio.' },
    ],
  },
};

type ChapterOverride = {
  focus: LocalizedText;
  proof: LocalizedText;
  antiPattern: LocalizedText;
};

const L = (en: string, fr: string, it: string): LocalizedText => ({ en, fr, it });

const CHAPTER_OVERRIDES: Record<string, Record<string, ChapterOverride>> = {
  'core-crm': {
    Contacts: {
      focus: L('Single source of truth for people and communication channels.', 'Source unique de verite pour les personnes et canaux de communication.', 'Fonte unica di verita per persone e canali di comunicazione.'),
      proof: L('Duplicate prevention and owner attribution are enforced.', 'Prevention des doublons et attribution owner sont enforcees.', 'Prevenzione duplicati e assegnazione owner sono applicate.'),
      antiPattern: L('Storing unqualified leads as contacts.', 'Stocker des leads non qualifies comme contacts.', 'Salvare lead non qualificati come contatti.'),
    },
    Companies: {
      focus: L('Account hierarchy and legal identifiers are clean and searchable.', 'Hierarchie comptes et identifiants legaux propres et recherchables.', 'Gerarchia account e identificativi legali puliti e ricercabili.'),
      proof: L('Domain uniqueness and account scoping are validated.', 'Unicite domaine et scope compte verifies.', 'Unicita dominio e scope account verificati.'),
      antiPattern: L('Multiple records for the same legal entity.', 'Multiples fiches pour une meme entite legale.', 'Record multipli per la stessa entita legale.'),
    },
    Leads: {
      focus: L('Lead intake is normalized before qualification.', 'Collecte leads normalisee avant qualification.', 'Raccolta lead normalizzata prima della qualifica.'),
      proof: L('Lead status and owner changes are trackable.', 'Changements statut/owner lead tracables.', 'Cambi stato/owner lead tracciabili.'),
      antiPattern: L('Skipping qualification criteria and source tracking.', 'Ignorer criteres de qualification et tracking source.', 'Saltare criteri di qualifica e tracciamento sorgente.'),
    },
    'Pipeline & Deals': {
      focus: L('Stages represent real business milestones.', 'Les etapes representent des jalons metier reels.', 'Gli stage rappresentano milestone business reali.'),
      proof: L('Stage moves preserve ordering and auditability.', 'Les mouvements d etape gardent ordre et auditabilite.', 'I movimenti stage preservano ordine e auditabilita.'),
      antiPattern: L('Using stages as free-text notes.', 'Utiliser les etapes comme notes libres.', 'Usare gli stage come note libere.'),
    },
    'Activities & Calendar': {
      focus: L('Every active opportunity has a next action with due date.', 'Chaque opportunite active a une prochaine action datee.', 'Ogni opportunita attiva ha una prossima azione con scadenza.'),
      proof: L('SLA for overdue tasks is monitored.', 'SLA des taches en retard monitore.', 'SLA delle attivita in ritardo monitorato.'),
      antiPattern: L('Closing deals without logged activity trail.', 'Cloturer des deals sans historique d activites.', 'Chiudere deal senza storico attivita.'),
    },
    'Search & Saved Views': {
      focus: L('Teams retrieve actionable lists in one click.', 'Les equipes recuperent listes actionnables en un clic.', 'I team recuperano liste azionabili in un click.'),
      proof: L('Saved views align with role-based workflows.', 'Vues enregistrees alignees sur workflows par role.', 'Viste salvate allineate ai workflow per ruolo.'),
      antiPattern: L('Ad-hoc filtering with no shared views.', 'Filtres ad-hoc sans vues partagees.', 'Filtri ad-hoc senza viste condivise.'),
    },
    'Import & Export': {
      focus: L('Bulk data operations preserve integrity and ownership.', 'Operations bulk conservent integrite et ownership.', 'Operazioni bulk preservano integrita e ownership.'),
      proof: L('Import mapping and rejection handling are documented.', 'Mapping import et gestion des rejets documentes.', 'Mapping import e gestione scarti documentati.'),
      antiPattern: L('Blind import without preview and rollback plan.', 'Import aveugle sans preview ni plan rollback.', 'Import cieco senza preview e piano rollback.'),
    },
  },
  'sales-billing': {
    'Products & Taxes': {
      focus: L('Catalog and tax matrix are versioned and compliant.', 'Catalogue et matrice taxe versionnes et conformes.', 'Catalogo e matrice tasse versionati e conformi.'),
      proof: L('Tax calculations match expected country rules.', 'Calculs de taxes conformes aux regles pays.', 'Calcoli fiscali coerenti con regole paese.'),
      antiPattern: L('Hardcoding tax rates in quote lines.', 'Coder en dur les taxes dans les lignes devis.', 'Hardcodare aliquote fiscali nelle righe preventivo.'),
    },
    Quotes: {
      focus: L('Quote lifecycle from draft to acceptance is controlled.', 'Cycle devis du brouillon a acceptation est controle.', 'Ciclo preventivo da bozza ad accettazione e controllato.'),
      proof: L('Approval gates and send permissions are enforced.', 'Gates approbation et permissions envoi enforcees.', 'Gate approvazione e permessi invio applicati.'),
      antiPattern: L('Editing accepted quotes without revision process.', 'Modifier un devis accepte sans processus de revision.', 'Modificare preventivo accettato senza processo di revisione.'),
    },
    Invoices: {
      focus: L('Invoicing stays consistent with fiscal and legal data.', 'Facturation coherente avec donnees fiscales et legales.', 'Fatturazione coerente con dati fiscali e legali.'),
      proof: L('PDF generation and references are stable.', 'Generation PDF et references stables.', 'Generazione PDF e riferimenti stabili.'),
      antiPattern: L('Issuing invoices from incomplete customer profiles.', 'Emettre des factures avec profil client incomplet.', 'Emettere fatture con profilo cliente incompleto.'),
    },
    'Payments & Credit Notes': {
      focus: L('Cash collection and adjustment flows are auditable.', 'Encaissement et ajustements sont auditables.', 'Incassi e rettifiche sono auditabili.'),
      proof: L('Partial payment and credit note scenarios are covered.', 'Cas paiement partiel et avoir couverts.', 'Scenari pagamento parziale e nota credito coperti.'),
      antiPattern: L('Manual balance edits outside payment records.', 'Edition manuelle des soldes hors paiements.', 'Modifica manuale saldi fuori dai record pagamento.'),
    },
    'Numbering Sequences': {
      focus: L('Document numbering is unique and legally ordered.', 'Numerotation des documents unique et legalement ordonnee.', 'Numerazione documenti unica e legalmente ordinata.'),
      proof: L('Sequence continuity is checked after deploy.', 'Continuite des sequences verifiee apres deploy.', 'Continuita sequenze verificata dopo deploy.'),
      antiPattern: L('Resetting sequences without audit rationale.', 'Reinitialiser des sequences sans justification audit.', 'Resettare sequenze senza razionale audit.'),
    },
    'PDF & Email Templates': {
      focus: L('Customer communication is branded and localized.', 'Communication client brandee et localisee.', 'Comunicazione cliente brandizzata e localizzata.'),
      proof: L('Template placeholders and CTA links are validated.', 'Placeholders templates et liens CTA verifies.', 'Placeholder template e link CTA validati.'),
      antiPattern: L('Shipping templates without multi-language review.', 'Publier des templates sans revue multilingue.', 'Pubblicare template senza review multilingua.'),
    },
  },
  automations: {
    'Workflow Builder': { focus: L('Workflow graph mirrors real process ownership.', 'Le graphe workflow reflete ownership metier reel.', 'Il grafo workflow riflette ownership di processo reale.'), proof: L('Definition validation blocks invalid operators.', 'Validation definition bloque operateurs invalides.', 'Validazione definizione blocca operatori non validi.'), antiPattern: L('One giant workflow for unrelated processes.', 'Un workflow geant pour des processus non lies.', 'Un workflow enorme per processi non correlati.') },
    Triggers: { focus: L('Triggers are deterministic and scoped.', 'Declencheurs deterministes et scopes.', 'Trigger deterministici e con scope corretto.'), proof: L('Trigger source and payload contract are tested.', 'Source trigger et contrat payload testes.', 'Sorgente trigger e contratto payload testati.'), antiPattern: L('Triggering on noisy events without filters.', 'Declencher sur evenements bruyants sans filtres.', 'Attivare trigger su eventi rumorosi senza filtri.') },
    Conditions: { focus: L('Conditions encode business policy, not guesswork.', 'Conditions encodent politique metier, pas intuition.', 'Condizioni codificano policy business, non intuizioni.'), proof: L('Condition branches produce expected candidates.', 'Branches condition produisent candidats attendus.', 'Branch condition producono candidati attesi.'), antiPattern: L('Duplicating condition logic across workflows.', 'Dupliquer la logique condition dans plusieurs workflows.', 'Duplicare logica condizioni su piu workflow.') },
    Actions: { focus: L('Actions are idempotent and permission-safe.', 'Actions idempotentes et sures cote permissions.', 'Azioni idempotenti e sicure lato permessi.'), proof: L('Approval-required actions enforce state machine.', 'Actions avec approbation respectent la machine d etat.', 'Azioni con approvazione rispettano la state machine.'), antiPattern: L('Direct execution of sensitive actions in simulate-only phase.', 'Execution directe d actions sensibles en phase simulate.', 'Esecuzione diretta azioni sensibili in fase simulate.') },
    Webhooks: { focus: L('Inbound/outbound webhooks are authenticated and replay-safe.', 'Webhooks entrants/sortants authentifies et anti-replay.', 'Webhook in/out autenticati e protetti da replay.'), proof: L('HMAC validation and retries are observable.', 'Validation HMAC et retries observables.', 'Validazione HMAC e retry osservabili.'), antiPattern: L('Accepting unsigned payloads in production.', 'Accepter payloads non signes en production.', 'Accettare payload non firmati in produzione.') },
    'Logs, Retry & DLQ': { focus: L('Failures are diagnosable and recoverable.', 'Echecs diagnostiquables et recuperables.', 'Errori diagnosticabili e recuperabili.'), proof: L('Run logs include cause, context and retry policy.', 'Logs run incluent cause, contexte et politique retry.', 'Log run includono causa, contesto e policy retry.'), antiPattern: L('Silent failures without alerting threshold.', 'Echecs silencieux sans seuil d alerte.', 'Errori silenziosi senza soglia di allerta.') },
  },
  'ai-pack': {
    'AI Overview': { focus: L('AI scope is explicit per team and use case.', 'Scope IA explicite par equipe et cas d usage.', 'Scope IA esplicito per team e caso d uso.'), proof: L('Feature flags and licensing gates are checked.', 'Feature flags et licences verifies.', 'Feature flag e licenze verificate.'), antiPattern: L('Global AI enablement without governance model.', 'Activation IA globale sans gouvernance.', 'Attivazione IA globale senza governance.') },
    Summaries: { focus: L('Summaries compress context without losing critical risk info.', 'Resumes compressent le contexte sans perdre les risques critiques.', 'I riassunti comprimono il contesto senza perdere rischi critici.'), proof: L('Summary quality reviewed against source records.', 'Qualite resume revue contre donnees source.', 'Qualita riassunto verificata sui record sorgente.'), antiPattern: L('Using summaries as sole source of truth.', 'Utiliser les resumes comme source unique de verite.', 'Usare riassunti come unica fonte di verita.') },
    'Lead Scoring': { focus: L('Scoring supports prioritization, not automatic rejection.', 'Le scoring sert la priorisation, pas le rejet automatique.', 'Lo scoring supporta priorita, non rifiuto automatico.'), proof: L('Score thresholds are calibrated from win/loss history.', 'Seuils scores calibres sur historique win/loss.', 'Soglie score calibrate su storico win/loss.'), antiPattern: L('Treating score as deterministic probability.', 'Traiter score comme probabilite deterministe.', 'Trattare score come probabilita deterministica.') },
    'AI Writing': { focus: L('Generated text respects tone, legal constraints and locale.', 'Texte genere respecte ton, contraintes legales et locale.', 'Testo generato rispetta tono, vincoli legali e lingua.'), proof: L('Final review workflow exists before send.', 'Workflow de revue finale existe avant envoi.', 'Esiste workflow di revisione finale prima dell invio.'), antiPattern: L('Sending AI drafts without human review.', 'Envoyer des brouillons IA sans revue humaine.', 'Inviare draft IA senza revisione umana.') },
    'Activation & Licensing': { focus: L('AI access is controlled by entitlement and policy.', 'Acces IA controle par entitlement et politique.', 'Accesso IA controllato da entitlement e policy.'), proof: L('Usage metrics and quota behavior are visible.', 'Metriques usage et comportement quotas visibles.', 'Metriche usage e comportamento quote visibili.'), antiPattern: L('Enabling premium AI features without license checks.', 'Activer des features IA premium sans verification licence.', 'Abilitare feature IA premium senza check licenza.') },
  },
  'ai-agents': {
    'Agents Overview': { focus: L('Agent portfolio is mapped by business objective.', 'Portefeuille agents mappe par objectif metier.', 'Portafoglio agenti mappato per obiettivo business.'), proof: L('Each agent has owner, scope and rollback path.', 'Chaque agent a owner, scope et rollback path.', 'Ogni agente ha owner, scope e rollback path.'), antiPattern: L('Running agents with undefined ownership.', 'Executer des agents sans ownership defini.', 'Eseguire agenti senza ownership definito.') },
    'Create Agent': { focus: L('Agent creation starts from constrained mission statement.', 'Creation agent commence par mission contrainte.', 'Creazione agente parte da missione con vincoli.'), proof: L('Input/output contract and permissions are explicit.', 'Contrat input/output et permissions explicites.', 'Contratto input/output e permessi espliciti.'), antiPattern: L('Overly broad mission and unrestricted actions.', 'Mission trop large et actions non restreintes.', 'Missione troppo ampia e azioni non limitate.') },
    'Configure Agent': { focus: L('Configuration sets hard limits for execution context.', 'Configuration fixe des limites strictes de contexte execution.', 'Configurazione imposta limiti rigidi di contesto esecuzione.'), proof: L('Allowed tools/actions are whitelisted.', 'Outils/actions autorises sur liste blanche.', 'Strumenti/azioni consentiti in whitelist.'), antiPattern: L('Config drift between staging and production.', 'Derive de configuration entre staging et production.', 'Drift configurazione tra staging e produzione.') },
    Monitoring: { focus: L('Monitoring focuses on behavior drift and risk patterns.', 'Monitoring focalise sur derive comportementale et patterns risque.', 'Monitoraggio focalizzato su drift comportamentale e pattern rischio.'), proof: L('Approval latency and failure causes are tracked.', 'Latence approbation et causes d echec suivies.', 'Latenza approvazione e cause errore tracciate.'), antiPattern: L('Watching volume only, ignoring quality signals.', 'Suivre seulement le volume en ignorant la qualite.', 'Monitorare solo volume ignorando qualita.') },
    'Assisted vs Auto Mode': { focus: L('Mode selection matches risk class and maturity.', 'Selection mode alignee sur classe risque et maturite.', 'Selezione modalita allineata a classe rischio e maturita.'), proof: L('Escalation from auto to assisted is documented.', 'Escalade auto vers assiste documentee.', 'Escalation da auto ad assistita documentata.'), antiPattern: L('Using auto mode for high-impact first releases.', 'Utiliser mode auto sur premiers releases a fort impact.', 'Usare modalita auto su prime release ad alto impatto.') },
    'Security & Limits': { focus: L('Security boundaries are enforceable and testable.', 'Frontieres de securite enforceables et testables.', 'Confini di sicurezza enforceable e testabili.'), proof: L('Cross-tenant and privilege escalation tests pass.', 'Tests cross-tenant et escalation privilges passent.', 'Test cross-tenant ed escalation privilegi superati.'), antiPattern: L('Relying on prompt text as sole security control.', 'S appuyer uniquement sur prompt pour la securite.', 'Affidarsi solo al prompt per la sicurezza.') },
  },
  'country-packs': {
    Overview: { focus: L('Country pack choice drives downstream compliance behavior.', 'Le choix du pack pays pilote la conformite aval.', 'La scelta country pack guida la compliance a valle.'), proof: L('Tenant country and tax pack fields are consistent.', 'Champs country/tax pack tenant coherents.', 'Campi country/tax pack tenant coerenti.'), antiPattern: L('Mixing legal rules from multiple countries in one flow.', 'Melanger regles legales de plusieurs pays dans un flux.', 'Mescolare regole legali di paesi diversi nello stesso flusso.') },
    'Italy: Partita IVA, FatturaPA XML, SDI': { focus: L('Italian e-invoicing identifiers and XML schema are valid.', 'Identifiants e-invoicing italiens et schema XML valides.', 'Identificativi e-invoicing italiani e schema XML validi.'), proof: L('SDI payloads pass local validation before submission.', 'Payloads SDI passent validation locale avant envoi.', 'Payload SDI superano validazione locale prima dell invio.'), antiPattern: L('Submitting XML without schema/version check.', 'Soumettre XML sans verifier schema/version.', 'Inviare XML senza controllo schema/versione.') },
    'Italy: Split, Reverse, Bollo': { focus: L('Special VAT regimes are applied by legal rule.', 'Regimes TVA speciaux appliques selon regle legale.', 'Regimi IVA speciali applicati secondo regola legale.'), proof: L('Split/reverse/bollo calculations are reproducible.', 'Calculs split/reverse/bollo reproductibles.', 'Calcoli split/reverse/bollo riproducibili.'), antiPattern: L('Manual overrides with no compliance trace.', 'Overrides manuels sans trace de conformite.', 'Override manuali senza traccia di compliance.') },
    'France: SIREN/SIRET, TVA, mentions legales': { focus: L('French legal identifiers and mandatory mentions are complete.', 'Identifiants legaux FR et mentions obligatoires completes.', 'Identificativi legali FR e menzioni obbligatorie complete.'), proof: L('Invoice preview includes all legal mentions.', 'Preview facture contient toutes les mentions legales.', 'Anteprima fattura include tutte le menzioni legali.'), antiPattern: L('Creating invoices with missing legal identity fields.', 'Creer des factures avec champs legaux incomplets.', 'Creare fatture con campi identita legale incompleti.') },
    'France: Factur-X, Chorus Pro, VIES': { focus: L('Interoperability and transmission channels are validated.', 'Interoperabilite et canaux de transmission validates.', 'Interoperabilita e canali di trasmissione validati.'), proof: L('Factur-X artifacts and VIES checks are archived.', 'Artefacts Factur-X et checks VIES archives.', 'Artefatti Factur-X e check VIES archiviati.'), antiPattern: L('Treating export format as optional in regulated flow.', 'Traiter le format d export comme optionnel en flux reglemente.', 'Trattare il formato export come opzionale in flusso regolato.') },
  },
  configuration: {
    'Global Settings': { focus: L('Baseline locale/currency/timezone are stable for all modules.', 'Baseline langue/devise/fuseau stable pour tous les modules.', 'Baseline lingua/valuta/timezone stabile per tutti i moduli.'), proof: L('No module overrides conflict with tenant defaults.', 'Aucun override module ne contredit les defaults tenant.', 'Nessun override modulo in conflitto con default tenant.'), antiPattern: L('Changing global settings without impact review.', 'Changer settings globaux sans revue d impact.', 'Cambiare global settings senza review impatto.') },
    'Custom Fields': { focus: L('Custom schema captures business specifics without noise.', 'Schema custom capte les specificites metier sans bruit.', 'Schema custom cattura specificita business senza rumore.'), proof: L('Validation and required rules are tested by role.', 'Regles validation/required testees par role.', 'Regole validation/required testate per ruolo.'), antiPattern: L('Uncontrolled field proliferation.', 'Proliferation non controlee de champs.', 'Proliferazione incontrollata di campi.') },
    Layouts: { focus: L('Layouts optimize operator speed and data completeness.', 'Layouts optimisent vitesse operateur et completude donnees.', 'Layout ottimizzano velocita operatore e completezza dati.'), proof: L('Primary actions stay visible on all screen sizes.', 'Actions primaires visibles sur tous ecrans.', 'Azioni primarie visibili su tutti gli schermi.'), antiPattern: L('Hiding critical fields behind secondary tabs.', 'Cacher champs critiques derriere onglets secondaires.', 'Nascondere campi critici dietro tab secondarie.') },
    Branding: { focus: L('Brand identity remains consistent across PDFs and emails.', 'Identite de marque coherente sur PDFs et emails.', 'Identita brand coerente su PDF ed email.'), proof: L('Logo/colors render correctly in customer artifacts.', 'Logo/couleurs correctement rendus dans artefacts client.', 'Logo/colori render correttamente negli artefatti cliente.'), antiPattern: L('Applying brand changes directly in production without preview.', 'Appliquer changements de marque en prod sans preview.', 'Applicare cambi brand in produzione senza preview.') },
    'Workflow Templates': { focus: L('Template library accelerates standard process rollout.', 'Bibliotheque templates accelere le rollout des processus standards.', 'Libreria template accelera rollout processi standard.'), proof: L('Template version and owner metadata are maintained.', 'Version template et metadata owner maintenues.', 'Versione template e metadata owner mantenute.'), antiPattern: L('Copy-paste workflows with no template governance.', 'Workflows copy-paste sans gouvernance template.', 'Workflow copiati/incollati senza governance template.') },
    'Feature Flags': { focus: L('Feature exposure is controlled by rollout policy.', 'Exposition des features controlee par politique rollout.', 'Esposizione feature controllata da policy rollout.'), proof: L('Flag state is tracked by environment and tenant.', 'Etat des flags suivi par environnement et tenant.', 'Stato flag tracciato per ambiente e tenant.'), antiPattern: L('Permanent temporary flags with no cleanup.', 'Flags temporaires devenus permanents sans cleanup.', 'Flag temporanei diventati permanenti senza cleanup.') },
  },
  'admin-guide': {
    'Tenant Management': { focus: L('Tenant boundaries and lifecycle are governed.', 'Frontieres et cycle de vie tenant gouvernes.', 'Confini e ciclo di vita tenant governati.'), proof: L('Create/update/delete actions are audited.', 'Actions create/update/delete auditees.', 'Azioni create/update/delete auditate.'), antiPattern: L('Cross-tenant operations from shared admin session.', 'Operations cross-tenant depuis session admin partagee.', 'Operazioni cross-tenant da sessione admin condivisa.') },
    'Users & Teams': { focus: L('Team membership aligns with operating model.', 'Membres equipes alignes avec modele operatoire.', 'Membri team allineati al modello operativo.'), proof: L('Default team and manager flows are verified.', 'Flows equipe par defaut et manager verifies.', 'Flussi team di default e manager verificati.'), antiPattern: L('Manual user assignment without ownership rules.', 'Affectation manuelle sans regles ownership.', 'Assegnazione manuale utenti senza regole ownership.') },
    'Advanced Roles & Permissions': { focus: L('RBAC reflects least-privilege principles.', 'RBAC applique le principe du moindre privilege.', 'RBAC applica principio del privilegio minimo.'), proof: L('Permission matrix tested with non-admin personas.', 'Matrice permissions testee avec personas non-admin.', 'Matrice permessi testata con personas non-admin.'), antiPattern: L('Granting owner-level rights as quick fix.', 'Donner droits owner comme correction rapide.', 'Concedere diritti owner come fix rapido.') },
    Licensing: { focus: L('Entitlements map to purchased and approved capabilities.', 'Entitlements alignes aux capacites achetees/validees.', 'Entitlement allineati a capacita acquistate/approvate.'), proof: L('License state changes are observable and reversible.', 'Changements etat licence observables et reversibles.', 'Cambi stato licenza osservabili e reversibili.'), antiPattern: L('Feature enablement detached from license policy.', 'Activation features deconnectee de la politique licence.', 'Abilitazione feature scollegata dalla policy licenza.') },
    'Backups & Restore': { focus: L('Backup strategy includes verified restore path.', 'Strategie backup inclut restore verifie.', 'Strategia backup include percorso restore verificato.'), proof: L('Restore drill restores latest critical data.', 'Drill restore restaure dernieres donnees critiques.', 'Drill restore ripristina dati critici recenti.'), antiPattern: L('Assuming backups work without test restore.', 'Supposer backup OK sans test restore.', 'Assumere backup ok senza test restore.') },
    'Audit Logs': { focus: L('Audit trail supports incident and compliance investigations.', 'Piste audit supporte investigations incident et conformite.', 'Audit trail supporta investigazioni incident e compliance.'), proof: L('High-risk actions include actor, time and target.', 'Actions haut risque incluent acteur, temps, cible.', 'Azioni ad alto rischio includono attore, tempo, target.'), antiPattern: L('Retaining logs with no retention policy.', 'Conserver logs sans politique de retention.', 'Conservare log senza policy di retention.') },
    'Health Monitoring': { focus: L('Health checks detect degraded service before users report it.', 'Checks sante detectent degradation avant retours utilisateurs.', 'Health check rilevano degradazione prima delle segnalazioni utenti.'), proof: L('Alert thresholds and ownership are documented.', 'Seuils alertes et ownership documentes.', 'Soglie allerta e ownership documentati.'), antiPattern: L('Monitoring without actionable response playbook.', 'Monitoring sans playbook de reponse actionnable.', 'Monitoraggio senza playbook di risposta azionabile.') },
  },
  portal: {
    'Portal Overview': { focus: L('Portal UX provides secure self-service access.', 'UX portail fournit un self-service securise.', 'UX portale fornisce self-service sicuro.'), proof: L('Portal session and identity boundaries are clear.', 'Session portail et frontieres identite claires.', 'Sessione portale e confini identita chiari.'), antiPattern: L('Treating portal as public catalog with no access controls.', 'Traiter le portail comme catalogue public sans controle acces.', 'Trattare il portale come catalogo pubblico senza controlli accesso.') },
    'Quote Acceptance': { focus: L('Customer acceptance is explicit, timestamped and traceable.', 'Acceptation client explicite, datee et tracable.', 'Accettazione cliente esplicita, timestampata e tracciabile.'), proof: L('Accepted quote state transitions are immutable.', 'Transitions etat devis accepte immuables.', 'Transizioni stato preventivo accettato immutabili.'), antiPattern: L('Manual status override after customer acceptance.', 'Override manuel du statut apres acceptation client.', 'Override manuale stato dopo accettazione cliente.') },
    'Invoice Download': { focus: L('Invoice access is scoped to authorized portal identity.', 'Acces facture scope a l identite portail autorisee.', 'Accesso fattura limitato all identita portale autorizzata.'), proof: L('Binary/PDF endpoints enforce ownership checks.', 'Endpoints binary/PDF enforce checks ownership.', 'Endpoint binary/PDF applicano controlli ownership.'), antiPattern: L('Direct file links without access verification.', 'Liens fichiers directs sans verification acces.', 'Link file diretti senza verifica accessi.') },
    'Access Security': { focus: L('Portal authentication tokens are short-lived and revocable.', 'Tokens auth portail courts et revocables.', 'Token auth portale brevi e revocabili.'), proof: L('Expired sessions fail with predictable responses.', 'Sessions expirees echouent avec reponses previsibles.', 'Sessioni scadute falliscono con risposte prevedibili.'), antiPattern: L('Long-lived reusable links for sensitive docs.', 'Liens reutilisables longue duree pour docs sensibles.', 'Link riutilizzabili a lunga durata per documenti sensibili.') },
  },
  deployment: {
    'SaaS Mode': { focus: L('Release process supports multi-tenant SaaS continuity.', 'Process release supporte continuite SaaS multi-tenant.', 'Processo release supporta continuita SaaS multi-tenant.'), proof: L('Current symlink switch and smoke tests are automated.', 'Bascule symlink current et smoke tests automatises.', 'Switch symlink current e smoke test automatizzati.'), antiPattern: L('Manual release steps with no rollback checkpoint.', 'Etapes release manuelles sans checkpoint rollback.', 'Step release manuali senza checkpoint rollback.') },
    'On-prem Installation': { focus: L('On-prem install is reproducible from documented baseline.', 'Install on-prem reproductible depuis baseline documentee.', 'Installazione on-prem riproducibile da baseline documentata.'), proof: L('Required services and permissions are pre-validated.', 'Services et permissions requis pre-valides.', 'Servizi e permessi richiesti pre-validati.'), antiPattern: L('Partial install docs that depend on tribal knowledge.', 'Doc d install partielle dependante de connaissance implicite.', 'Doc installazione parziale dipendente da conoscenza implicita.') },
    'Docker Setup': { focus: L('Container setup matches production-like networking and volumes.', 'Setup conteneur aligne avec reseau/volumes prod-like.', 'Setup container allineato a networking/volumi production-like.'), proof: L('Persistent volumes and env vars are verified at startup.', 'Volumes persistants et env vars verifies au demarrage.', 'Volumi persistenti ed env vars verificati all avvio.'), antiPattern: L('Ephemeral storage for critical artifacts.', 'Stockage ephemere pour artefacts critiques.', 'Storage effimero per artefatti critici.') },
    'Environment Variables': { focus: L('Environment contracts are explicit, minimal and secure.', 'Contrats d environnement explicites, minimaux et securises.', 'Contratti environment espliciti, minimi e sicuri.'), proof: L('Secrets rotation and required vars checks exist.', 'Rotation secrets et checks vars obligatoires existent.', 'Rotazione segreti e check variabili obbligatorie esistono.'), antiPattern: L('Drift between shared env and deployed release.', 'Derive entre env shared et release deployee.', 'Drift tra env condiviso e release deployata.') },
    'Upgrade Process': { focus: L('Upgrade path preserves data and backward compatibility.', 'Parcours upgrade preserve donnees et compatibilite arriere.', 'Percorso upgrade preserva dati e backward compatibility.'), proof: L('Migrations and cache clear sequence is deterministic.', 'Sequence migrations et cache clear deterministe.', 'Sequenza migration e cache clear deterministica.'), antiPattern: L('Running upgrade steps in arbitrary order.', 'Executer etapes upgrade dans ordre arbitraire.', 'Eseguire step upgrade in ordine arbitrario.') },
    Backups: { focus: L('Backup lifecycle supports point-in-time recovery objectives.', 'Cycle backup supporte objectifs de reprise point-in-time.', 'Ciclo backup supporta obiettivi recovery point-in-time.'), proof: L('Restore test and retention policy are versioned.', 'Tests restore et politique retention versionnes.', 'Test restore e policy retention versionati.'), antiPattern: L('Backups stored without encryption or restore test.', 'Backups stockes sans chiffrement ni test restore.', 'Backup salvati senza cifratura o test restore.') },
  },
};

export function chapterContentFor(slug: string, chapterKey: string, chapterTitle: string): ChapterDocContent {
  const t = (en: string, fr: string, it: string): LocalizedText => ({ en, fr, it });
  const specific = CHAPTER_OVERRIDES[slug]?.[chapterKey];

  if (specific) {
    return {
      summary: t(
        `${chapterTitle} formalizes a mission-critical standard for this module.`,
        `${chapterTitle} formalise un standard mission-critical du module.`,
        `${chapterTitle} formalizza uno standard mission-critical del modulo.`,
      ),
      outcomes: [
        specific.focus,
        t(
          `Operational evidence is captured for ${chapterTitle}.`,
          `Une preuve operationnelle est capturee pour ${chapterTitle}.`,
          `Una prova operativa viene catturata per ${chapterTitle}.`,
        ),
      ],
      checklist: [
        specific.proof,
        t(
          'Run one positive and one negative scenario before sign-off.',
          'Executer un scenario positif et un scenario negatif avant validation.',
          'Eseguire uno scenario positivo e uno negativo prima del via libera.',
        ),
        t(
          'Validate behavior with non-admin permissions.',
          'Valider le comportement avec permissions non-admin.',
          'Validare il comportamento con permessi non-admin.',
        ),
      ],
      pitfalls: [
        specific.antiPattern,
        t(
          'Skipping audit/log validation for this chapter.',
          'Ignorer la validation audit/log sur ce chapitre.',
          'Saltare la validazione audit/log su questo capitolo.',
        ),
        t(
          'Promoting to production without rollback path.',
          'Promouvoir en production sans chemin de rollback.',
          'Promuovere in produzione senza percorso di rollback.',
        ),
      ],
    };
  }

  const domainFocus = (() => {
    switch (slug) {
      case 'core-crm':
        return t('Pipeline discipline and data quality', 'Discipline pipeline et qualite de donnees', 'Disciplina pipeline e qualita dati');
      case 'sales-billing':
        return t('Revenue predictability and collection speed', 'Previsibilite revenus et vitesse d encaissement', 'Prevedibilita ricavi e velocita incasso');
      case 'automations':
        return t('Execution consistency with low manual load', 'Coherence execution avec faible charge manuelle', 'Coerenza esecuzione con bassa operativita manuale');
      case 'ai-pack':
      case 'ai-agents':
        return t('AI productivity under governance', 'Productivite IA sous gouvernance', 'Produttivita IA con governance');
      case 'country-packs':
        return t('Country compliance and legal acceptance', 'Conformite pays et acceptation legale', 'Compliance paese e accettazione legale');
      case 'deployment':
      case 'runbooks':
        return t('Operational reliability and recoverability', 'Fiabilite operationnelle et recuperabilite', 'Affidabilita operativa e recuperabilita');
      default:
        return t('Operational maturity and shared standards', 'Maturite operationnelle et standards partages', 'Maturita operativa e standard condivisi');
    }
  })();

  return {
    summary: t(
      `${chapterTitle} defines the practical standard for this module and how teams execute it daily.`,
      `${chapterTitle} definit le standard pratique du module et la maniere de l executer au quotidien.`,
      `${chapterTitle} definisce lo standard pratico del modulo e il modo di esecuzione quotidiano.`,
    ),
    outcomes: [
      t(
        `A repeatable process for ${chapterTitle} is documented and shared.`,
        `Un processus repetable pour ${chapterTitle} est documente et partage.`,
        `Un processo ripetibile per ${chapterTitle} e documentato e condiviso.`,
      ),
      t(
        `Controls are measurable against ${domainFocus.en}.`,
        `Les controles sont mesurables face a ${domainFocus.fr}.`,
        `I controlli sono misurabili rispetto a ${domainFocus.it}.`,
      ),
    ],
    checklist: [
      t('Test the full UI flow with a standard user account.', 'Tester le flux UI complet avec un compte utilisateur standard.', 'Testare il flusso UI completo con account utente standard.'),
      t('Validate API behavior and permissions for the same scenario.', 'Valider le comportement API et les permissions sur le meme scenario.', 'Validare comportamento API e permessi sullo stesso scenario.'),
      t('Record at least one edge case and expected fallback.', 'Documenter au moins un cas limite et fallback attendu.', 'Documentare almeno un edge case e fallback atteso.'),
    ],
    pitfalls: [
      t('Do not rely on admin-only testing.', 'Ne pas se limiter a des tests admin uniquement.', 'Non limitarsi a test con account admin.'),
      t('Avoid implicit process steps not written in docs.', 'Eviter les etapes implicites non ecrites dans la doc.', 'Evitare step impliciti non scritti in documentazione.'),
      t('Do not ship without logging and troubleshooting clues.', 'Ne pas livrer sans logs et indices de troubleshooting.', 'Non rilasciare senza log e indizi di troubleshooting.'),
    ],
  };
}
