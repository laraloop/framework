import { Stack, AspectRatio } from '@astryxdesign/core';
import { TextValue } from './TextValue';
export type ImageContent = { src: string | null; alt: string };
export type ImageProps = {
  imageWidth: number;
  ratio: number;
  fit: 'cover' | 'contain' | 'center';
};
export function ImageValue({
  src,
  alt,
  imageWidth,
  ratio,
  fit,
}: ImageContent & ImageProps) {
  return src === null ? (
    <TextValue text={null} />
  ) : (
    <Stack width={imageWidth} maxWidth="100%">
      <AspectRatio ratio={ratio} fit={fit}>
        <img src={src} alt={alt} />
      </AspectRatio>
    </Stack>
  );
}
