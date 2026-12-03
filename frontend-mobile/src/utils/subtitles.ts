export type Cue = { start: number; end: number; text: string };

const TIMING = /((?:\d+:)?\d+:\d+[.,]\d+)\s*-->\s*((?:\d+:)?\d+:\d+[.,]\d+)/;

const seconds = (stamp: string) => stamp.replace(',', '.').split(':').reduce((total, part) => total * 60 + Number(part), 0);

/** Lee subtítulos WebVTT o SRT. */
export function parseSubtitles(file: string): Cue[] {
  return file.replace(/\r\n?/g, '\n').split(/\n{2,}/).flatMap((block) => {
    const lines = block.trim().split('\n');
    const at = lines.findIndex((line) => TIMING.test(line));
    const timing = at >= 0 && lines[at].match(TIMING);
    if (!timing) return [];

    return { start: seconds(timing[1]), end: seconds(timing[2]), text: lines.slice(at + 1).join('\n').replace(/<[^>]+>/g, '') };
  });
}
