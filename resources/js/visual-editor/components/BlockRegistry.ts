/**
 * Block component registry for the Visual Editor canvas.
 *
 * Maps block type strings (from the backend BlockRegistry) to React
 * components. Backend validation rules remain authoritative — this is
 * purely a presentation mapping for the editor canvas.
 */

import type { BlockNode } from '@/types/document';
import type { ComponentType } from 'react';

export interface BlockComponentProps {
  block: BlockNode;
  isSelected: boolean;
  onSelect: (uuid: string) => void;
  onUpdateConfig: (uuid: string, config: BlockNode['config']) => void;
  onUpdateDesign: (uuid: string, design: BlockNode['design']) => void;
  children?: React.ReactNode;
}

export interface BlockComponentRegistry {
  [type: string]: ComponentType<BlockComponentProps>;
}

export type UnknownBlockComponent = ComponentType<BlockComponentProps>;
export const blockRegistry: BlockComponentRegistry = {};

export function registerBlock(type: string, component: ComponentType<BlockComponentProps>): void {
  blockRegistry[type] = component;
}

export function getBlockComponent(type: string): ComponentType<BlockComponentProps> | undefined {
  return blockRegistry[type];
}
