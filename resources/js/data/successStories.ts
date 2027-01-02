// resources/js/data/successStories.ts

// The Success Stories page, written once: professional musicians who hold a
// Trinity diploma, and Trinity's own success stories. Facts checked against
// each person's public page in January 2027.
//
// Rules for an entry (Paul, 2 Jan 2027):
// - The person, their employer or their agent has already published the letters.
//   Wikipedia alone is not enough.
// - Write facts that stay true: "has recorded", never "still" or "currently".
//   SuccessStoriesTest fails on the words that go out of date.
// - Links are https only: browsers warn visitors before opening an http page.
// - No photos and no quotes without permission. Children: first name only.
// - A "proof" comment is the public page that shows the letters, when the
//   person's own site (the link we show) does not.

export const SUCCESS_STORIES_PATH = '/success-stories'

export const SUCCESS_STORIES_CHECKED = 'January 2027'

export const TRINITY_STORIES_URL = 'https://www.trinitycollege.com/about-us/success-stories'

export interface Musician {
  name: string
  letters: string
  instrument: string
  detail: string
  link: string
  linkText: string
}

export interface MusicianGroup {
  id: string
  title: string
  columns: 2 | 3
  musicians: Musician[]
}

export const MUSICIAN_GROUPS: MusicianGroup[] = [
  {
    id: 'orchestras',
    title: 'In the orchestra',
    columns: 3,
    musicians: [
      {
        name: 'Paul Beniston',
        letters: 'FTCL',
        instrument: 'Trumpet',
        detail: 'Joined the London Philharmonic Orchestra as Principal Trumpet in 1994. Featured on its recordings of Mahler’s Fifth Symphony and Shostakovich’s First Piano Concerto.',
        link: 'https://www.ram.ac.uk/profile/paul-beniston',
        linkText: 'Royal Academy of Music profile',
      },
      {
        name: 'Gareth Small',
        letters: 'LTCL',
        instrument: 'Trumpet',
        detail: 'Joined the Hallé in 1993 and became its Principal Trumpet in 2007. Has been guest Principal Trumpet with most of Britain’s orchestras.',
        link: 'https://www.ram.ac.uk/profile/gareth-small',
        linkText: 'Royal Academy of Music profile',
      },
      {
        name: 'Margaret Faultless',
        letters: 'FTCL',
        instrument: 'Violin',
        detail: 'Has co-led the Orchestra of the Age of Enlightenment, and led the Amsterdam Baroque Orchestra for 12 years, recording Bach’s cantatas.',
        link: 'https://www.ram.ac.uk/profile/margaret-faultless',
        linkText: 'Royal Academy of Music profile',
      },
      {
        name: 'Daniel Bates',
        letters: 'FTCL',
        instrument: 'Oboe',
        detail: 'Has held principal oboe posts with the Irish Chamber Orchestra, the City of London Sinfonia and the Royal Northern Sinfonia.',
        link: 'https://danielsebastianbates.com/biography',
        linkText: 'Visit his website',
      },
      {
        name: 'Tony Hougham',
        letters: 'LTCL',
        instrument: 'Double bass',
        detail: 'Appointed principal double bass of the Orchestra of the Royal Opera House in 1986. Has been guest principal with the London Symphony, London Philharmonic and Royal Philharmonic orchestras.',
        link: 'https://www.rcm.ac.uk/strings/professors/details?id=01883',
        linkText: 'Royal College of Music profile',
      },
      {
        name: 'Cameron Sinclair',
        letters: 'LTCL',
        instrument: 'Percussion',
        detail: 'Has been section principal of the Glyndebourne Sinfonia and worked with the Philharmonia. Also a composer, whose choral work won a British Composer Award.',
        link: 'https://www.rcm.ac.uk/junior/rcmjdteachers/details?id=01406',
        linkText: 'Royal College of Music profile',
      },
      {
        name: 'Paul Denegri',
        letters: 'LTCL FTCL',
        instrument: 'Trumpet',
        detail: 'Has performed and recorded with orchestras including the BBC Symphony, and led brass teaching at Wells Cathedral School for 31 years.',
        link: 'https://www.pauldenegripandon.com',
        linkText: 'Visit his website',
      },
      {
        name: 'Hilary Dennis',
        letters: 'FTCL',
        instrument: 'Oboe',
        detail: 'Principal oboist of the Camerata of London from its first season in 2000. Has been the soloist in concertos by Richard Strauss, Bach and Alwyn.',
        link: 'https://www.hilarydennis.co.uk',
        linkText: 'Visit her website',
      },
      {
        name: 'Boyan Ivanov',
        letters: 'FTCL',
        instrument: 'Clarinet',
        detail: 'Appointed Principal Clarinet of the Hastings Philharmonic in 2016. Has performed at the Royal Albert Hall, the Barbican and the Royal Festival Hall.',
        link: 'https://encoremusicians.com/Boyan-Ivanov',
        linkText: 'See his profile',
      },
    ],
  },
  {
    id: 'soloists',
    title: 'On the concert platform',
    columns: 3,
    musicians: [
      {
        name: 'Ian Tracey',
        letters: 'FTCL',
        instrument: 'Organ',
        detail: 'Organist of Liverpool Cathedral from 1980 to 2026, and Chorus Master to the Royal Liverpool Philharmonic for 38 years. Has toured widely in Europe, America and Australia, and recorded for EMI, Chandos and Priory.',
        // proof: https://www.liturgicalmusicians.org/patron.html
        // His own site, iantracey.com, has no secure version, so browsers warn.
        link: 'https://liverpoolcathedral.org.uk/farewell-to-professor-ian-tracey/',
        linkText: 'Read Liverpool Cathedral’s tribute',
      },
      {
        name: 'Vincent Ong',
        letters: 'LTCL',
        instrument: 'Piano',
        detail: 'The first Malaysian to reach the final and win a prize at the International Chopin Piano Competition, in 2025, seven years after taking his LTCL.',
        link: 'https://www.trinitycollege.com/about-us/success-stories/Vincent-Ong-story',
        linkText: 'Read his story on Trinity’s site',
      },
      {
        name: 'Carol Williams',
        letters: 'FTCL',
        instrument: 'Organ',
        detail: 'San Diego’s Civic Organist Emerita, and appointed Organist of Hull City Hall in 2026. Has performed across the UK, Europe, America and Asia.',
        // proof: https://ignatius.nyc/music/concerts/carol-williams/
        link: 'https://www.drcarolwilliams.co.uk',
        linkText: 'Visit her website',
      },
      {
        name: 'Mark Tanner',
        letters: 'FTCL',
        instrument: 'Piano',
        detail: 'Has given many recitals at Wigmore Hall, performed on five continents and recorded rarely heard British piano music.',
        // proof: https://www.jackdaws.org.uk/course-leaders/piano/mark-tanner/
        link: 'https://www.marktanner.info',
        linkText: 'Visit his website',
      },
      {
        name: 'Susan Landale',
        letters: 'LTCL',
        instrument: 'Organ',
        detail: 'Won the first international organ competition at the St Albans festival, and was organist of St George’s Anglican Church in Paris for 18 years.',
        link: 'https://www.ram.ac.uk/profile/susan-landale',
        linkText: 'Royal Academy of Music profile',
      },
      {
        name: 'Richard Deering',
        letters: 'FTCL',
        instrument: 'Piano',
        detail: 'His work as a pianist has taken him to more than 90 countries, from remote villages to major cities.',
        // proof: https://www.sande-award.co.uk/patron--adjudicators/
        link: 'https://www.impulse-music.co.uk/richarddeering',
        linkText: 'Read more about him',
      },
      {
        name: 'Geoffrey Govier',
        letters: 'LTCL',
        instrument: 'Fortepiano',
        detail: 'A specialist in early pianos who has performed in Europe, America, New Zealand and the Far East, and made recordings with leading period-instrument groups.',
        link: 'https://www.rcm.ac.uk/hp/professors/details?id=01542',
        linkText: 'Royal College of Music profile',
      },
      {
        name: 'Juan Rezzuto',
        letters: 'FTCL',
        instrument: 'Piano',
        detail: 'Concert pianist and composer who founded the WKMT piano school in London.',
        // proof: https://www.piano-composer-teacher-london.co.uk/
        link: 'https://juanrezzuto.com',
        linkText: 'Visit his website',
      },
      {
        name: 'David Hobourn',
        letters: 'LTCL FTCL',
        instrument: 'Organ',
        detail: 'Was Organ Scholar at Canterbury Cathedral and Assistant Organist at Bristol Cathedral, and has directed choirs in France and New Zealand.',
        link: 'https://organistsonline.org/organist/David-Hobourn',
        linkText: 'See his profile',
      },
    ],
  },
  {
    id: 'rock-pop-jazz',
    title: 'Rock, pop and jazz',
    columns: 3,
    musicians: [
      {
        name: 'Ollie Woods',
        letters: 'FTCL',
        instrument: 'Drums',
        detail: 'Session drummer who has played with Cynthia Erivo at the London Palladium, toured Asia with Samantha Barks and worked on projects for BBC Radio 1.',
        link: 'https://www.olliewoodsdrums.com',
        linkText: 'Visit his website',
      },
      {
        name: 'Martin Speake',
        letters: 'LTCL FTCL',
        instrument: 'Saxophone',
        detail: 'Has made many jazz albums as leader, including Change of Heart on ECM, and toured Europe, Africa and the Americas with the saxophone quartet Itchy Fingers.',
        // proof: https://www.ram.ac.uk/profile/martin-speake
        link: 'https://www.martinspeake.com',
        linkText: 'Visit his website',
      },
      {
        name: 'Jade Gall',
        letters: 'FTCL',
        instrument: 'Saxophone and flute',
        detail: 'Has worked across jazz, pop, classical and musical theatre, and been heard on BBC Radio.',
        link: 'https://jadegall.com/bio',
        linkText: 'Visit her website',
      },
      {
        name: 'Mike Lovatt',
        letters: 'LTCL',
        instrument: 'Trumpet',
        detail: 'Has been principal trumpet of the BBC Big Band and the John Wilson Orchestra, and a featured soloist on film scores including Avengers: Endgame and Judy.',
        link: 'https://www.rcm.ac.uk/brass/professors/details?id=03299',
        linkText: 'Royal College of Music profile',
      },
      {
        name: 'Paula Gardiner',
        letters: 'LTCL FTCL',
        instrument: 'Double bass',
        detail: 'Jazz bassist and composer who has led her own bands and written for theatre, radio and film. Head of Jazz at the Royal Welsh College of Music and Drama until 2023.',
        link: 'https://www.rwcmd.ac.uk/staff/paula-gardiner',
        linkText: 'Royal Welsh College profile',
      },
      {
        name: 'Martin Little',
        letters: 'FTCL',
        instrument: 'Saxophone',
        detail: 'Has played everything from classical to big band jazz, in venues from jazz clubs to the state ballroom at Buckingham Palace.',
        link: 'https://www.martinlittle.co.uk/index.php/biography/',
        linkText: 'Visit his website',
      },
    ],
  },
  {
    id: 'military-bands',
    title: 'Military bands',
    columns: 2,
    musicians: [
      {
        name: 'Rachel Smith',
        letters: 'FTCL',
        instrument: 'Flute',
        detail: 'Has been principal flute of the Band of the Coldstream Guards, and performed in concert halls across Europe, the USA and Japan.',
        // proof: https://www.householddivision.org.uk/musicians-articles-smith
        link: 'https://www.rachelsmithflute.co.uk',
        linkText: 'Visit her website',
      },
      {
        name: 'Andy Lightfoot',
        letters: 'LTCL FTCL',
        instrument: 'Clarinet and saxophone',
        detail: 'Has been principal clarinet and saxophone of the Band of the Welsh Guards, playing at events such as Trooping the Colour.',
        link: 'https://encoremusicians.com/Andy-Lightfoot',
        linkText: 'See his profile',
      },
    ],
  },
  {
    id: 'teachers-composers',
    title: 'Teaching and composing',
    columns: 3,
    musicians: [
      {
        name: 'Vanessa Latarche',
        letters: 'FTCL',
        instrument: 'Piano',
        detail: 'Appointed Head of Keyboard at the Royal College of Music in 2005. Has performed all 48 of Bach’s Preludes and Fugues over four evenings in a row.',
        link: 'https://www.rcm.ac.uk/keyboard/professors/details?id=92233',
        linkText: 'Royal College of Music profile',
      },
      {
        name: 'Caroline Emery',
        letters: 'LTCL',
        instrument: 'Double bass',
        detail: 'Helped open up the double bass to young children through the Yorke Mini-Bass Project from 1984, and wrote the Bass is Best books.',
        link: 'https://www.rcm.ac.uk/strings/professors/details?id=01261',
        linkText: 'Royal College of Music profile',
      },
      {
        name: 'John Hardy',
        letters: 'LTCL',
        instrument: 'Composer and trumpet',
        detail: 'Has composed for film, opera and theatre in Wales and around the world. His LTCL was on the trumpet.',
        link: 'https://www.rwcmd.ac.uk/staff/john-hardy',
        linkText: 'Royal Welsh College profile',
      },
      {
        name: 'Simon Carr',
        letters: 'LTCL FTCL',
        instrument: 'Woodwind',
        detail: 'Led woodwind and brass at Radley College for 27 years, alongside orchestral, session and musical theatre work.',
        link: 'https://www.ram.ac.uk/profile/simon-carr',
        linkText: 'Royal Academy of Music profile',
      },
      {
        name: 'Jonathan Clinch',
        letters: 'FTCL',
        instrument: 'Organ',
        detail: 'Organist and lecturer who completed Herbert Howells’s unfinished Cello Concerto, recorded with the Royal Scottish National Orchestra.',
        link: 'https://www.ram.ac.uk/profile/jonathan-clinch',
        linkText: 'Royal Academy of Music profile',
      },
      {
        name: 'Briony Cox-Williams',
        letters: 'FTCL',
        instrument: 'Piano',
        detail: 'Pianist and researcher whose work has centred on women in music, from the salons of the 1800s onwards.',
        link: 'https://www.ram.ac.uk/profile/briony-cox-williams',
        linkText: 'Royal Academy of Music profile',
      },
    ],
  },
]

export interface TrinityStory {
  name: string
  exam: string
  detail: string
  link: string
  /** Trinity's own YouTube video of the story, when there is one. */
  youtubeId?: string
}

// Trinity's own stories, in our words, each linking to the full one there.
export const TRINITY_STORIES: TrinityStory[] = [
  {
    name: 'Joseph',
    exam: 'Grade 8 Rock & Pop Guitar',
    detail: 'At 11 he played Zack in the touring production of School of Rock. He says learning his exam songs helped him learn the solos.',
    link: `${TRINITY_STORIES_URL}/joseph`,
    youtubeId: 'fUZKNIWwl64',
  },
  {
    name: 'Bertie',
    exam: 'Grade 7 Rock & Pop Drums',
    detail: 'By 12 he had been in the film Wonka and in The Witches at the National Theatre, and was working through his drum grades.',
    link: `${TRINITY_STORIES_URL}/bertie`,
  },
  {
    name: 'Kayleigh',
    exam: 'Grade 5 Rock & Pop Vocals',
    detail: 'A blood infection took away her singing voice. She built it back up and passed her exam.',
    link: `${TRINITY_STORIES_URL}/kayleigh`,
    youtubeId: 'QkhtQZXwSRg',
  },
  {
    name: 'Miguel',
    exam: 'LTCL Piano',
    detail: 'Came back to the piano after around 25 years away, and went from graded exams to a diploma.',
    link: `${TRINITY_STORIES_URL}/Miguel`,
  },
  {
    name: 'Aurora',
    exam: 'LTCL Violin',
    detail: 'Took her first Trinity exam at five. By 15 she had her LTCL and had played as a soloist at festivals around Europe.',
    link: `${TRINITY_STORIES_URL}/aurora-darrigo-story`,
  },
  {
    name: 'Lara',
    exam: 'Singing teacher',
    detail: 'After a long career as a professional singer she began teaching, and says Trinity’s syllabus changed the way she plans lessons.',
    link: `${TRINITY_STORIES_URL}/lara`,
  },
]
