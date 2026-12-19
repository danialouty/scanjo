import { useLanguage } from '../useLanguage'

const guides = {
  "MRI Scan": {
    "slug": "mri-scan",
    "duration": "15–60 min",
    "description": "A strong magnet and radio waves create detailed pictures of organs and soft tissues.",
    "prepare": "Leave jewellery at home. Before your visit, tell the team about implants, metal fragments, kidney problems or possible pregnancy. Ask whether you need contrast or special meal instructions.",
    "during": "You lie still inside a scanner. It makes loud knocking sounds. Tell the team in advance if enclosed spaces make you anxious."
  },
  "CT Scan": {
    "slug": "ct-scan",
    "duration": "10–20 min",
    "description": "CT combines X-rays taken from different angles to show cross-sections of the body.",
    "prepare": "Ask whether you need to fast or receive contrast. Mention kidney problems, possible pregnancy or previous reactions to contrast.",
    "during": "The table moves through a wide ring. You may be asked to hold your breath briefly."
  },
  "X-ray": {
    "slug": "x-ray",
    "duration": "A few minutes",
    "description": "X-rays show structures such as bones and the chest. The images help clinicians check for changes or injuries.",
    "prepare": "Wear clothes without metal near the area being examined. Tell the team if you might be pregnant. Ask about special instructions if contrast is planned.",
    "during": "You may stand, sit or lie down. Stay still while the images are taken, sometimes from several angles."
  },
  "Ultrasound": {
    "slug": "ultrasound-scan",
    "duration": "10–45 min",
    "description": "Ultrasound uses sound waves to show organs and other structures in real time.",
    "prepare": "Preparation depends on the area. Ask the center if you need a full bladder, fasting or neither before your visit.",
    "during": "For an external scan, the clinician applies gel and moves a probe over the skin. Some scans use an internal probe."
  },
  "PET-CT Scan": {
    "slug": "pet-scan",
    "duration": "30–60 min + preparation",
    "description": "PET shows how tissues are working. CT helps locate that activity in the body.",
    "prepare": "Ask about food, exercise and medication instructions in advance. Tell the team about diabetes, breastfeeding or possible pregnancy.",
    "during": "A tracer is usually injected about an hour before imaging. Allow extra time to rest before the scan."
  },
  "Mammography": {
    "slug": "breast-screening-mammogram/what-happens-at-your-breast-screening-appointment",
    "duration": "A few minutes per screening",
    "description": "A mammogram uses X-rays to look for changes in breast tissue.",
    "prepare": "Wear a separate top and avoid deodorant or powder on the breasts and underarms that day. Tell the center about breast implants.",
    "during": "Each breast is briefly compressed between plates for imaging. Tell the radiographer if it hurts."
  }
}

export default function ScanGuide({ scan }) {
  const language = useLanguage()
  const explanation = scan[language]?.trim()
  const guide = guides[scan.name]
  return <article className="scan-guide">
    <div className="scan-heading">
      <h3>{scan.name || 'Unlisted scan'}</h3>
      {guide && <span><i className="fa-regular fa-clock" aria-hidden="true" /> {guide.duration}</span>}
    </div>
    {explanation && <p className="scan-explanation" translate="no" lang={language} dir={language === 'ar' ? 'rtl' : 'ltr'}>{explanation}</p>}
    {guide ? <>
      <p>{guide.description}</p>
      <div className="scan-columns">
        <div><h4><i className="fa-solid fa-clipboard-check" aria-hidden="true" /> How to prepare</h4><p>{guide.prepare}</p></div>
        <div><h4><i className="fa-solid fa-circle-info" aria-hidden="true" /> During the scan</h4><p>{guide.during}</p></div>
      </div>
      <a href={'https://www.nhs.uk/tests-and-treatments/' + guide.slug + '/'} target="_blank" rel="noreferrer">NHS patient guide ↗</a>
    </> : !explanation && <p>{scan.description || 'Confirm the exact scan protocol with the center before booking.'}</p>}
    {!scan.id && <p>No catalog match</p>}
  </article>
}
