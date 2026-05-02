export type ShapeKind = 'circle' | 'square' | 'triangle' | 'rectangle';

/** Default sizes (feet) used when placing the next floor shape from the palette. */
export interface ShapePlacementDefaults {
  circleDiameter: number;
  squareSide: number;
  triangleBase: number;
  rectWidth: number;
  rectHeight: number;
}

export interface FurnitureItem {
  id: string;
  floor_plan_id: string;
  type: 'table' | 'chair' | 'row' | 'shape' | 'text';
  x: number;
  y: number;
  width: number;
  height: number;
  rotation: number;
  group_id?: string | null;
  /** Reserved-seating ticket type UUID */
  ticket_type?: string | null;
  /** @deprecated Legacy layouts only — prefer `ticket_type` */
  category?: string | null;
  section_label?: string | null;
  /** Some JSON sources use camelCase */
  sectionLabel?: string | null;
  seat_count?: number | null;
  curve?: number | null;
  seat_spacing?: number | null;
  row_label?: string | null;
  row_label_enabled?: boolean | null;
  chair_count?: number | null;
  open_spaces?: number | null;
  automatic_radius?: boolean | null;
  table_label?: string | null;
  table_label_visible?: boolean | null;
  seat_label_start?: number | null;
  seat_label_direction?: string | null;
  row_label_format?: string | null;
  row_label_start_at?: number | null;
  row_label_direction?: string | null;
  row_label_position?: string | null;
  row_displayed_type?: string | null;
  seat_label_format?: string | null;
  seat_displayed_type?: string | null;
  seat_label_enabled?: boolean | null;
  seat_label_start_at?: number | null;
  seat_label_dir?: string | null;
  /** Floor-plan decoration (not a sellable seat). */
  shape_kind?: ShapeKind | null;
  shape_fill?: string | null;
  shape_stroke?: string | null;
  /** Free-standing label text (not row/table section label). */
  text_content?: string | null;
  /** CSS hex fill for floor text (editor + published map). */
  text_color?: string | null;
  /** Optional background behind label; null/empty = transparent. */
  text_background_color?: string | null;
  /** Font scale vs. box height in the editor (0.2–1.4); Konva map uses same ratio. */
  text_size_ratio?: number | null;
}

export interface FloorPlan {
  id: string;
  name: string;
  width: number;
  height: number;
  created_at: string;
  updated_at: string;
  user_id: string | null;
}

export interface FurnitureTemplate {
  type: 'table' | 'chair' | 'row' | 'shape' | 'text';
  width: number;
  height: number;
  label: string;
  chairs?: number;
  shape_kind?: ShapeKind;
}
