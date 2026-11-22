export type BlockNode = {
  id: string;
  type: string;
  props: Record<string, any>;
  styles?: StyleProps;
  children?: BlockNode[];
};

export type GalleryImage = { url: string; caption?: string };

export type FloorPlan = {
  name: string;
  url?: string;
  area?: number;
  beds?: number;
  baths?: number;
};

export type Agent = {
  id: number;
  name: string;
  slug: string;
  role: string;
  photo?: string | null;
  email?: string | null;
  phone?: string | null;
  license?: string | null;
  bio: string;
  specialties: string[];
  socials: Record<string, string>;
  featured: boolean;
  published: boolean;
};

export type Property = {
  id: number;
  title: string;
  slug: string;
  description: string;
  price: number;
  currency: string;
  priceOnRequest: boolean;
  listingType: string;
  status: string;
  propertyType: string;
  bedrooms: number;
  bathrooms: number;
  area: number;
  areaUnit: string;
  lotSize?: number | null;
  yearBuilt?: number | null;
  garage: number;
  address?: string | null;
  city?: string | null;
  region?: string | null;
  postalCode?: string | null;
  country: string;
  lat?: number | null;
  lng?: number | null;
  coverImage?: string | null;
  images: GalleryImage[];
  amenities: string[];
  floorPlans: FloorPlan[];
  videoTour?: string | null;
  agentId?: number | null;
  featured: boolean;
  published: boolean;
  views: number;
  seoTitle?: string | null;
  seoDescription?: string | null;
  updatedAt?: string;
  agent?: Agent | null;
};

export type StyleProps = {
  paddingTop?: number;
  paddingRight?: number;
  paddingBottom?: number;
  paddingLeft?: number;
  marginTop?: number;
  marginBottom?: number;
  background?: string;
  backgroundImage?: string;
  backgroundSize?: string;
  backgroundPosition?: string;
  overlay?: number;
  textColor?: string;
  fontSize?: number;
  fontWeight?: number | string;
  lineHeight?: number;
  letterSpacing?: number;
  textAlign?: "left" | "center" | "right" | "justify";
  fontFamily?: string;
  textTransform?: string;
  radius?: number;
  borderWidth?: number;
  borderColor?: string;
  borderStyle?: string;
  shadow?: string;
  maxWidth?: number | string;
  align?: "left" | "center" | "right" | "stretch";
  width?: number | string;
  height?: number;
  opacity?: number;
  hideMobile?: boolean;
  hideDesktop?: boolean;
  anchorId?: string;
  customClass?: string;
};

export type PageSettings = {
  seoTitle?: string;
  seoDescription?: string;
  ogImage?: string;
  bodyBackground?: string;
  contentWidth?: number;
  fontFamily?: string;
  headingFont?: string;
  accentColor?: string;
  customCss?: string;
  hideFromNav?: boolean;
};

export type FieldDef = {
  name: string;
  label: string;
  type:
    | "text"
    | "textarea"
    | "richtext"
    | "number"
    | "range"
    | "select"
    | "toggle"
    | "color"
    | "image"
    | "url"
    | "icon"
    | "code"
    | "repeater"
    | "property"
    | "agent"
    | "tags";
  options?: { label: string; value: any }[];
  min?: number;
  max?: number;
  step?: number;
  placeholder?: string;
  help?: string;
  itemFields?: FieldDef[];
  itemLabel?: string;
  columns?: number;
};

export type BlockDefinition = {
  type: string;
  label: string;
  icon: string;
  category: "basic" | "media" | "layout" | "marketing" | "property" | "agents" | "advanced";
  description?: string;
  container?: boolean;
  accepts?: string[];
  textBlock?: boolean;
  defaultProps: () => Record<string, any>;
  defaultStyles?: () => StyleProps;
  fields: FieldDef[];
};

export type PatternDefinition = {
  id: string;
  label: string;
  icon: string;
  category: string;
  description?: string;
  build: () => BlockNode;
};
