/**
 * Block component barrel export.
 * Registers all block components with the block registry.
 */

import { registerBlock } from '../BlockRegistry';
import { HeroBlock } from './Hero';
import { RichTextBlock } from './RichText';
import { ProjectGridBlock } from './ProjectGrid';
import { StatisticsBlock } from './Statistics';
import { CtaBlock } from './Cta';
import { EnquiryFormBlock } from './EnquiryForm';
import { GalleryBlock } from './Gallery';
import { EditorialBlock } from './Editorial';
import { CompanyIntroBlock } from './CompanyIntro';
import { FeatureListBlock } from './FeatureList';
import { LeadershipGridBlock } from './LeadershipGrid';
import { LeaderMessageBlock } from './LeaderMessage';
import { NoticeBlock } from './Notice';
import { TimelineBlock } from './Timeline';
import { ProjectMapBlock } from './ProjectMap';
import { UnknownBlock } from './Unknown';

registerBlock('hero', HeroBlock);
registerBlock('rich_text', RichTextBlock);
registerBlock('project_grid', ProjectGridBlock);
registerBlock('statistics', StatisticsBlock);
registerBlock('cta', CtaBlock);
registerBlock('enquiry_form', EnquiryFormBlock);
registerBlock('gallery', GalleryBlock);
registerBlock('editorial', EditorialBlock);
registerBlock('company_intro', CompanyIntroBlock);
registerBlock('feature_list', FeatureListBlock);
registerBlock('leadership_grid', LeadershipGridBlock);
registerBlock('leader_message', LeaderMessageBlock);
registerBlock('notice', NoticeBlock);
registerBlock('timeline', TimelineBlock);
registerBlock('project_map', ProjectMapBlock);

// Fallback for unknown types — registered under a sentinel key so the
// canvas can look it up when a block type has no component.
registerBlock('__unknown__', UnknownBlock);
