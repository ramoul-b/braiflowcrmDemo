'use client';

import { notFound } from 'next/navigation';
import { useLocale } from 'next-intl';
import { PORTAL_DOC_CATEGORY_BY_SLUG, pickText } from './nav';
import { MODULE_DOC_CONTENT, chapterContentFor } from './docs-content';

type Props = {
  slug: string;
};

type DomainCopy = {
  audienceBody: string;
  prereqItems: string[];
  pathBody: string;
  chapterGoalPrefix: string;
  checklistItems: string[];
  successItems: string[];
};

type CopyLabels = {
  audienceTitle: string;
  prereqTitle: string;
  pathTitle: string;
  checklistTitle: string;
  successTitle: string;
};

type ChapterGuideLabels = {
  outcomeTitle: string;
  validationTitle: string;
  riskTitle: string;
};

type ChapterGuide = {
  outcome: string;
  validation: string;
  risk: string;
};

function labelsFor(locale: string): CopyLabels {
  if (locale === 'fr') {
    return {
      audienceTitle: 'Public cible',
      prereqTitle: 'Prerequis',
      pathTitle: 'Parcours recommande',
      checklistTitle: 'Checklist go-live',
      successTitle: 'Criteres de succes',
    };
  }

  if (locale === 'it') {
    return {
      audienceTitle: 'Pubblico target',
      prereqTitle: 'Prerequisiti',
      pathTitle: 'Percorso consigliato',
      checklistTitle: 'Checklist go-live',
      successTitle: 'Criteri di successo',
    };
  }

  return {
    audienceTitle: 'Target Audience',
    prereqTitle: 'Prerequisites',
    pathTitle: 'Recommended Path',
    checklistTitle: 'Go-live Checklist',
    successTitle: 'Success Criteria',
  };
}

function baseCopy(locale: string): DomainCopy {
  if (locale === 'fr') {
    return {
      audienceBody: 'Owners, managers, operations, et toute personne responsable de la qualite de livraison sur ce domaine.',
      prereqItems: [
        'Acces au tenant avec les permissions adaptees.',
        'Configuration de base validee (equipes, roles, devise, timezone).',
        'Visibilite sur les logs et le monitoring pour investiguer rapidement.',
      ],
      pathBody: 'Suivre les chapitres dans l ordre pour aller de la configuration a l execution en production.',
      chapterGoalPrefix: 'Objectif:',
      checklistItems: [
        'Les permissions sensibles sont testees avec un compte non admin.',
        'Les flux critiques sont verifies de bout en bout.',
        'Les messages d erreur sont comprehensibles et actionnables.',
        'Un runbook d incident est disponible pour ce domaine.',
      ],
      successItems: [
        'Temps de prise en main reduit pour une nouvelle equipe.',
        'Aucune action critique ne depend d une connaissance implicite.',
        'Le support peut diagnostiquer un incident en moins de 15 minutes.',
      ],
    };
  }

  if (locale === 'it') {
    return {
      audienceBody: 'Owner, manager, operations e chiunque sia responsabile della qualita di consegna su questo dominio.',
      prereqItems: [
        'Accesso al tenant con permessi adeguati.',
        'Configurazione base validata (team, ruoli, valuta, timezone).',
        'Visibilita su log e monitoring per investigare rapidamente.',
      ],
      pathBody: 'Seguire i capitoli in ordine per passare dalla configurazione all esecuzione in produzione.',
      chapterGoalPrefix: 'Obiettivo:',
      checklistItems: [
        'I permessi sensibili sono testati con un account non admin.',
        'I flussi critici sono verificati end-to-end.',
        'I messaggi di errore sono comprensibili e azionabili.',
        'E disponibile un runbook incidente per questo dominio.',
      ],
      successItems: [
        'Tempo di onboarding ridotto per nuovi team.',
        'Nessuna azione critica dipende da conoscenze implicite.',
        'Il supporto puo diagnosticare un incidente in meno di 15 minuti.',
      ],
    };
  }

  return {
    audienceBody: 'Owners, managers, operations, and anyone accountable for delivery quality in this domain.',
    prereqItems: [
      'Tenant access with the required permissions.',
      'Baseline setup validated (teams, roles, currency, timezone).',
      'Log and monitoring visibility for fast investigation.',
    ],
    pathBody: 'Follow chapters in order to move from configuration to production execution.',
    chapterGoalPrefix: 'Goal:',
    checklistItems: [
      'Sensitive permissions are tested with a non-admin account.',
      'Critical business flows are verified end-to-end.',
      'Error messages are understandable and actionable.',
      'An incident runbook exists for this domain.',
    ],
    successItems: [
      'Faster onboarding for a new team.',
      'No critical action depends on implicit tribal knowledge.',
      'Support can diagnose an incident in under 15 minutes.',
    ],
  };
}

function domainSpecificCopy(slug: string, locale: string): Partial<DomainCopy> {
  const t = (en: string, fr: string, it: string): string => {
    if (locale === 'fr') return fr;
    if (locale === 'it') return it;
    return en;
  };

  const list = (en: string[], fr: string[], it: string[]): string[] => {
    if (locale === 'fr') return fr;
    if (locale === 'it') return it;
    return en;
  };

  switch (slug) {
    case 'getting-started':
      return {
        audienceBody: t(
          'New tenant owners and first operators onboarding the workspace.',
          'Nouveaux owners de tenant et premiers operateurs qui mettent en place le workspace.',
          'Nuovi owner del tenant e primi operatori che configurano il workspace.',
        ),
        prereqItems: list(
          ['Valid registration flow and email verification.', 'Default team and owner role available.', 'Core modules visible in sidebar.'],
          ['Flux d inscription valide et verification email active.', 'Equipe par defaut et role owner disponibles.', 'Modules coeur visibles dans la sidebar.'],
          ['Flusso di registrazione valido e verifica email attiva.', 'Team di default e ruolo owner disponibili.', 'Moduli core visibili nella sidebar.'],
        ),
        pathBody: t(
          'Start from setup and governance before enabling advanced modules.',
          'Commencer par la configuration et la gouvernance avant les modules avances.',
          'Partire da setup e governance prima di attivare i moduli avanzati.',
        ),
      };
    case 'core-crm':
      return {
        audienceBody: t(
          'Sales reps and account managers handling daily pipeline activity.',
          'Commerciaux et account managers qui pilotent le pipeline au quotidien.',
          'Sales e account manager che gestiscono il pipeline ogni giorno.',
        ),
        prereqItems: list(
          ['Teams and owner assignment rules configured.', 'Import mapping ready for contacts and companies.', 'Deal stages defined per pipeline.'],
          ['Regles equipes et attribution owner configurees.', 'Mapping d import pret pour contacts et entreprises.', 'Etapes d opportunites definies par pipeline.'],
          ['Regole team e assegnazione owner configurate.', 'Mapping import pronto per contatti e aziende.', 'Stage opportunita definiti per pipeline.'],
        ),
        checklistItems: list(
          ['Duplicate checks validated on email and phone.', 'Lead-to-contact conversion tested.', 'Kanban move and reorder verified with team scoping.'],
          ['Controle de doublons valide sur email et telephone.', 'Conversion lead vers contact testee.', 'Mouvements kanban et reorder verifies avec scope equipe.'],
          ['Controllo duplicati validato su email e telefono.', 'Conversione lead in contatto testata.', 'Movimenti kanban e reorder verificati con scope team.'],
        ),
      };
    case 'sales-billing':
      return {
        audienceBody: t(
          'Finance and sales ops managing quote-to-cash and collections.',
          'Finance et sales ops qui gerent le quote-to-cash et l encaissement.',
          'Finance e sales ops che gestiscono quote-to-cash e incassi.',
        ),
        prereqItems: list(
          ['Product catalog and tax rates configured.', 'Numbering sequences defined per document.', 'PDF storage and public links verified.'],
          ['Catalogue produits et taxes configures.', 'Sequences de numerotation definies par document.', 'Stockage PDF et liens publics verifies.'],
          ['Catalogo prodotti e aliquote configurati.', 'Sequenze numerazione definite per documento.', 'Storage PDF e link pubblici verificati.'],
        ),
        checklistItems: list(
          ['Quote approval flow and send permission validated.', 'Invoice payment and credit note lifecycle tested.', 'PDF generation and download checked from UI and API.'],
          ['Workflow approbation devis et permission d envoi valides.', 'Cycle paiement facture et avoir teste.', 'Generation PDF et telechargement verifies via UI et API.'],
          ['Flusso approvazione preventivo e permesso invio validati.', 'Ciclo pagamento fattura e nota credito testato.', 'Generazione PDF e download verificati via UI e API.'],
        ),
      };
    case 'automations':
      return {
        audienceBody: t(
          'Operations teams building workflow automations with guardrails.',
          'Equipe operations qui construit des automatisations workflow avec garde-fous.',
          'Team operations che costruisce automazioni workflow con guardrail.',
        ),
        prereqItems: list(
          ['Workflow permissions enabled for target roles.', 'At least one active trigger source available.', 'Execution mode policy (simulate vs execute) decided.'],
          ['Permissions workflow actives pour les roles cibles.', 'Au moins une source de trigger active disponible.', 'Politique mode execution (simulate vs execute) definie.'],
          ['Permessi workflow attivi per i ruoli target.', 'Almeno una sorgente trigger attiva disponibile.', 'Politica modalita esecuzione (simulate vs execute) definita.'],
        ),
        checklistItems: list(
          ['Run test returns candidates and logs.', 'Failed runs emit actionable error payloads.', 'Retry and dead-letter handling documented.'],
          ['Run test retourne candidats et logs.', 'Les echecs de run exposent des erreurs actionnables.', 'Retry et gestion dead-letter documentes.'],
          ['Run test restituisce candidati e log.', 'I run falliti espongono errori azionabili.', 'Retry e gestione dead-letter documentati.'],
        ),
      };
    case 'ai-pack':
      return {
        audienceBody: t(
          'Revenue teams using AI summaries and drafting with governance.',
          'Equipes revenue qui utilisent resumes IA et redaction avec gouvernance.',
          'Team revenue che usano riassunti IA e scrittura con governance.',
        ),
        prereqItems: list(
          ['AI feature flag and licensing active.', 'Audit logging enabled for AI endpoints.', 'Prompt templates reviewed by business owner.'],
          ['Feature flag IA et licence actives.', 'Audit log active pour endpoints IA.', 'Templates de prompt revus par le responsable metier.'],
          ['Feature flag IA e licenza attive.', 'Audit log attivo sugli endpoint IA.', 'Template prompt revisionati dal responsabile business.'],
        ),
      };
    case 'ai-agents':
      return {
        audienceBody: t(
          'Admins and reviewers supervising autonomous or assisted agents.',
          'Admins et reviewers qui supervisent des agents autonomes ou assistes.',
          'Admin e reviewer che supervisionano agenti autonomi o assistiti.',
        ),
        prereqItems: list(
          ['Agent roles and approval permissions assigned.', 'Action execution policy approved by compliance.', 'Monitoring dashboard access enabled.'],
          ['Roles agent et permissions d approbation assignees.', 'Politique d execution des actions validee par conformite.', 'Acces dashboard monitoring active.'],
          ['Ruoli agente e permessi approvazione assegnati.', 'Policy esecuzione azioni approvata dalla compliance.', 'Accesso dashboard monitoraggio abilitato.'],
        ),
      };
    case 'country-packs':
      return {
        audienceBody: t(
          'Finance and legal teams handling country-specific e-invoicing rules.',
          'Equipes finance et legal qui gerent les regles e-invoicing par pays.',
          'Team finance e legal che gestiscono regole e-invoicing per paese.',
        ),
        prereqItems: list(
          ['Country code and tax pack selected in tenant settings.', 'Company identifiers validated (VAT/SIREN/SIRET/CF).', 'Regulatory endpoint credentials available when required.'],
          ['Code pays et tax pack selectionnes dans les parametres tenant.', 'Identifiants entreprise valides (TVA/SIREN/SIRET/CF).', 'Credentials endpoints reglementaires disponibles si necessaire.'],
          ['Country code e tax pack selezionati nelle impostazioni tenant.', 'Identificativi azienda validati (IVA/SIREN/SIRET/CF).', 'Credenziali endpoint normativi disponibili se richiesto.'],
        ),
      };
    case 'configuration':
      return {
        audienceBody: t(
          'Platform admins shaping workspace behavior and field model.',
          'Admins plateforme qui structurent le comportement workspace et le modele de champs.',
          'Admin piattaforma che definiscono comportamento workspace e modello campi.',
        ),
      };
    case 'admin-guide':
      return {
        audienceBody: t(
          'Tenant owners responsible for access governance and platform health.',
          'Owners tenant responsables de la gouvernance des acces et de la sante plateforme.',
          'Owner tenant responsabili della governance accessi e della salute piattaforma.',
        ),
      };
    case 'portal':
      return {
        audienceBody: t(
          'Client-facing teams managing portal access and customer experience.',
          'Equipes front-client qui gerent acces portail et experience client.',
          'Team customer-facing che gestiscono accesso portale ed esperienza cliente.',
        ),
        checklistItems: list(
          ['Portal quote acceptance tested on mobile and desktop.', 'Invoice PDF access scoped to contact owner.', 'Session expiration and token renewal validated.'],
          ['Acceptation devis portail testee sur mobile et desktop.', 'Acces PDF facture scope au bon contact.', 'Expiration session et renouvellement token valides.'],
          ['Accettazione preventivo su portale testata su mobile e desktop.', 'Accesso PDF fattura limitato al contatto corretto.', 'Scadenza sessione e rinnovo token validati.'],
        ),
      };
    case 'technical-reference':
      return {
        audienceBody: t(
          'Developers integrating API, events, and multi-tenant constraints.',
          'Developpeurs qui integrent API, events et contraintes multi-tenant.',
          'Sviluppatori che integrano API, eventi e vincoli multi-tenant.',
        ),
      };
    case 'deployment':
      return {
        audienceBody: t(
          'DevOps teams operating CI/CD, releases, and rollback safety.',
          'Equipes DevOps qui operent CI/CD, releases et securite rollback.',
          'Team DevOps che operano CI/CD, release e sicurezza rollback.',
        ),
        checklistItems: list(
          ['Release symlink, shared storage, and permissions validated.', 'Config/cache clear strategy documented.', 'Rollback procedure tested on previous release.'],
          ['Symlink release, storage partage et permissions validates.', 'Strategie de purge config/cache documentee.', 'Procedure rollback testee sur release precedente.'],
          ['Symlink release, storage condiviso e permessi validati.', 'Strategia pulizia config/cache documentata.', 'Procedura rollback testata su release precedente.'],
        ),
      };
    case 'security-compliance':
      return {
        audienceBody: t(
          'Security and compliance officers validating policy enforcement.',
          'Responsables securite et conformite qui valident l application des politiques.',
          'Responsabili sicurezza e compliance che validano enforcement delle policy.',
        ),
      };
    case 'runbooks':
      return {
        audienceBody: t(
          'On-call engineers handling incidents with fast recovery playbooks.',
          'Engineers on-call qui traitent les incidents avec des playbooks de reprise rapide.',
          'Ingegneri on-call che gestiscono incidenti con playbook di recovery rapido.',
        ),
      };
    case 'release-notes':
      return {
        audienceBody: t(
          'Product and support teams tracking change impact by version.',
          'Equipes produit et support qui suivent l impact des changements par version.',
          'Team prodotto e supporto che tracciano impatto cambiamenti per versione.',
        ),
      };
    case 'faq':
      return {
        audienceBody: t(
          'Support and customer success teams answering recurring questions.',
          'Equipes support et customer success qui traitent les questions recurrentes.',
          'Team supporto e customer success che gestiscono domande ricorrenti.',
        ),
      };
    default:
      return {};
  }
}

function chapterGuideLabels(locale: string): ChapterGuideLabels {
  if (locale === 'fr') {
    return {
      outcomeTitle: 'Resultat attendu',
      validationTitle: 'Validation rapide',
      riskTitle: 'Risque a eviter',
    };
  }

  if (locale === 'it') {
    return {
      outcomeTitle: 'Risultato atteso',
      validationTitle: 'Validazione rapida',
      riskTitle: 'Rischio da evitare',
    };
  }

  return {
    outcomeTitle: 'Expected Outcome',
    validationTitle: 'Quick Validation',
    riskTitle: 'Risk To Avoid',
  };
}

function chapterGuideFor(slug: string, chapterTitle: string, idx: number, locale: string): ChapterGuide {
  const t = (en: string, fr: string, it: string): string => {
    if (locale === 'fr') return fr;
    if (locale === 'it') return it;
    return en;
  };

  const domainFocus = (() => {
    switch (slug) {
      case 'core-crm':
        return t('pipeline quality and ownership', 'qualite du pipeline et ownership', 'qualita del pipeline e ownership');
      case 'sales-billing':
        return t('quote-to-cash reliability', 'fiabilite quote-to-cash', 'affidabilita quote-to-cash');
      case 'automations':
        return t('safe workflow execution', 'execution workflow securisee', 'esecuzione workflow sicura');
      case 'ai-pack':
      case 'ai-agents':
        return t('governed AI usage', 'usage IA sous gouvernance', 'uso IA con governance');
      case 'country-packs':
        return t('regulatory compliance', 'conformite reglementaire', 'compliance normativa');
      case 'deployment':
      case 'runbooks':
        return t('operational resilience', 'resilience operationnelle', 'resilienza operativa');
      default:
        return t('delivery consistency', 'coherence de livraison', 'coerenza di delivery');
    }
  })();

  const validationRef = (() => {
    switch (slug) {
      case 'core-crm':
        return '/api/v1/contacts';
      case 'sales-billing':
        return '/api/v1/quotes';
      case 'automations':
        return '/api/v1/workflows/{id}/run-test';
      case 'ai-pack':
        return '/api/v1/ai/*';
      case 'ai-agents':
        return '/api/v1/agents';
      case 'country-packs':
        return '/api/v1/invoices/*';
      case 'portal':
        return '/api/v1/portal/*';
      default:
        return '/api/v1/me';
    }
  })();

  return {
    outcome: t(
      `After this chapter, the team can standardize "${chapterTitle}" with measurable controls for ${domainFocus}.`,
      `Apres ce chapitre, l equipe peut standardiser "${chapterTitle}" avec des controles mesurables pour la ${domainFocus}.`,
      `Dopo questo capitolo, il team puo standardizzare "${chapterTitle}" con controlli misurabili per la ${domainFocus}.`,
    ),
    validation: t(
      `Validate via UI flow and API probe (${validationRef}), then confirm expected permissions and logs.`,
      `Valider via le parcours UI et un probe API (${validationRef}), puis confirmer permissions et logs attendus.`,
      `Validare tramite flusso UI e probe API (${validationRef}), poi confermare permessi e log attesi.`,
    ),
    risk: t(
      `Do not move to chapter ${idx + 2} before edge cases and access scope are confirmed for this step.`,
      `Ne pas passer au chapitre ${idx + 2} avant validation des cas limites et du scope d acces pour cette etape.`,
      `Non passare al capitolo ${idx + 2} prima di validare edge case e scope accessi di questo step.`,
    ),
  };
}

export default function CategoryPage({ slug }: Props): JSX.Element {
  const locale = useLocale();
  const category = PORTAL_DOC_CATEGORY_BY_SLUG[slug];

  if (!category) {
    notFound();
  }

  const labels = labelsFor(locale);
  const guideLabels = chapterGuideLabels(locale);
  const moduleContent = MODULE_DOC_CONTENT[slug];
  const copy: DomainCopy = {
    ...baseCopy(locale),
    ...domainSpecificCopy(slug, locale),
  };

  return (
    <article className="space-y-6">
      <header>
        <h2 className="text-2xl font-semibold text-slate-100">{pickText(category.title, locale)}</h2>
        <p className="mt-2 text-sm text-slate-400">{pickText(category.description, locale)}</p>
      </header>

      <section className="grid grid-cols-1 gap-4 lg:grid-cols-2">
        <div className="rounded-2xl border border-slate-800 bg-slate-950/50 p-5">
          <h3 className="text-sm font-semibold uppercase tracking-widest text-slate-400">{labels.audienceTitle}</h3>
          <p className="mt-3 text-sm text-slate-300">{copy.audienceBody}</p>
        </div>
        <div className="rounded-2xl border border-slate-800 bg-slate-950/50 p-5">
          <h3 className="text-sm font-semibold uppercase tracking-widest text-slate-400">{labels.prereqTitle}</h3>
          <ul className="mt-3 list-disc space-y-2 pl-5 text-sm text-slate-300">
            {copy.prereqItems.map((item) => (
              <li key={item}>{item}</li>
            ))}
          </ul>
        </div>
      </section>

      {moduleContent ? (
        <section className="grid grid-cols-1 gap-4 lg:grid-cols-2">
          <div className="rounded-2xl border border-indigo-500/30 bg-indigo-500/10 p-5">
            <h3 className="text-sm font-semibold uppercase tracking-widest text-indigo-200">
              {locale === 'fr' ? 'Positionnement module' : locale === 'it' ? 'Posizionamento modulo' : 'Module Positioning'}
            </h3>
            <p className="mt-3 text-sm text-indigo-100">{pickText(moduleContent.positioning, locale)}</p>
            <h4 className="mt-4 text-xs font-semibold uppercase tracking-widest text-indigo-200">
              {locale === 'fr' ? 'Cas d usage prioritaires' : locale === 'it' ? 'Use case prioritari' : 'Priority Use Cases'}
            </h4>
            <ul className="mt-2 list-disc space-y-1 pl-5 text-xs text-indigo-100">
              {moduleContent.useCases.map((item) => (
                <li key={pickText(item, locale)}>{pickText(item, locale)}</li>
              ))}
            </ul>
          </div>
          <div className="rounded-2xl border border-cyan-500/30 bg-cyan-500/10 p-5">
            <h3 className="text-sm font-semibold uppercase tracking-widest text-cyan-200">
              {locale === 'fr' ? 'Mode operatoire' : locale === 'it' ? 'Modello operativo' : 'Operating Model'}
            </h3>
            <ul className="mt-3 list-disc space-y-1 pl-5 text-xs text-cyan-100">
              {moduleContent.operatingModel.map((item) => (
                <li key={pickText(item, locale)}>{pickText(item, locale)}</li>
              ))}
            </ul>
            <h4 className="mt-4 text-xs font-semibold uppercase tracking-widest text-cyan-200">
              KPI
            </h4>
            <ul className="mt-2 list-disc space-y-1 pl-5 text-xs text-cyan-100">
              {moduleContent.kpis.map((item) => (
                <li key={pickText(item, locale)}>{pickText(item, locale)}</li>
              ))}
            </ul>
          </div>
        </section>
      ) : null}

      <section className="rounded-2xl border border-slate-800 bg-slate-950/50 p-5">
        <h3 className="text-sm font-semibold uppercase tracking-widest text-slate-400">{labels.pathTitle}</h3>
        <p className="mt-2 text-sm text-slate-400">{copy.pathBody}</p>
        <ol className="mt-4 space-y-3">
          {category.chapters.map((chapter, idx) => {
            const title = pickText(chapter, locale);
            const chapterId = `chapter-${idx + 1}`;
            const guide = chapterGuideFor(slug, title, idx, locale);
            const chapterContent = chapterContentFor(slug, chapter.en, title);
            return (
              <li id={chapterId} key={`${slug}-${idx}`} className="scroll-mt-24 rounded-xl border border-slate-800 bg-slate-900/30 p-4">
                <p className="text-sm font-semibold text-slate-100">
                  {idx + 1}. {title}
                </p>
                <p className="mt-1 text-xs text-slate-400">
                  {copy.chapterGoalPrefix} {title}
                </p>
                <p className="mt-2 text-xs text-slate-300">{pickText(chapterContent.summary, locale)}</p>
                <div className="mt-3 grid grid-cols-1 gap-3 lg:grid-cols-3">
                  <div className="rounded-lg border border-slate-800 bg-slate-950/60 p-3">
                    <p className="text-[11px] font-semibold uppercase tracking-wider text-slate-400">{guideLabels.outcomeTitle}</p>
                    <p className="mt-1 text-xs text-slate-300">{guide.outcome}</p>
                    <ul className="mt-2 list-disc space-y-1 pl-4 text-[11px] text-slate-400">
                      {chapterContent.outcomes.map((item) => (
                        <li key={pickText(item, locale)}>{pickText(item, locale)}</li>
                      ))}
                    </ul>
                  </div>
                  <div className="rounded-lg border border-slate-800 bg-slate-950/60 p-3">
                    <p className="text-[11px] font-semibold uppercase tracking-wider text-slate-400">{guideLabels.validationTitle}</p>
                    <p className="mt-1 text-xs text-slate-300">{guide.validation}</p>
                    <ul className="mt-2 list-disc space-y-1 pl-4 text-[11px] text-slate-400">
                      {chapterContent.checklist.map((item) => (
                        <li key={pickText(item, locale)}>{pickText(item, locale)}</li>
                      ))}
                    </ul>
                  </div>
                  <div className="rounded-lg border border-slate-800 bg-slate-950/60 p-3">
                    <p className="text-[11px] font-semibold uppercase tracking-wider text-slate-400">{guideLabels.riskTitle}</p>
                    <p className="mt-1 text-xs text-slate-300">{guide.risk}</p>
                    <ul className="mt-2 list-disc space-y-1 pl-4 text-[11px] text-slate-400">
                      {chapterContent.pitfalls.map((item) => (
                        <li key={pickText(item, locale)}>{pickText(item, locale)}</li>
                      ))}
                    </ul>
                  </div>
                </div>
              </li>
            );
          })}
        </ol>
      </section>

      <section className="grid grid-cols-1 gap-4 lg:grid-cols-2">
        <div className="rounded-2xl border border-amber-500/30 bg-amber-500/10 p-5">
          <h3 className="text-sm font-semibold uppercase tracking-widest text-amber-200">{labels.checklistTitle}</h3>
          <ul className="mt-3 list-disc space-y-2 pl-5 text-sm text-amber-100">
            {copy.checklistItems.map((item) => (
              <li key={item}>{item}</li>
            ))}
          </ul>
        </div>
        <div className="rounded-2xl border border-emerald-500/30 bg-emerald-500/10 p-5">
          <h3 className="text-sm font-semibold uppercase tracking-widest text-emerald-200">{labels.successTitle}</h3>
          <ul className="mt-3 list-disc space-y-2 pl-5 text-sm text-emerald-100">
            {copy.successItems.map((item) => (
              <li key={item}>{item}</li>
            ))}
          </ul>
        </div>
      </section>
    </article>
  );
}
